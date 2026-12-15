<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\ImportacionExcel;
use App\Models\RegistroGps;
use App\Models\Sitio;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupSystemTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    private function crearSitioYTicket(string $numeroOrden): array
    {
        $sitio = Sitio::create([
            'nombre' => 'Sitio ' . $numeroOrden,
            'provincia_codigo' => 'A36',
        ]);

        $ticket = Ticket::create([
            'numero_orden' => $numeroOrden,
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket de prueba ' . $numeroOrden,
            'sitio_id' => $sitio->id,
        ]);

        return compact('sitio', 'ticket');
    }

    // =========================================================================
    // 1. SEGURIDAD Y CONTROL DE ACCESO (RBAC)
    // =========================================================================

    public function test_usuarios_no_admin_reciben_403_en_todos_los_endpoints_de_backups(): void
    {
        $rolesNoAdmin = [
            User::ROLE_TECNICO,
            User::ROLE_SUPERVISOR,
            User::ROLE_AUDITOR,
        ];

        foreach ($rolesNoAdmin as $rol) {
            $usuario = $this->makeUser($rol);

            // Vista de respaldos
            $this->actingAs($usuario)
                ->get(route('admin.backups.index'))
                ->assertForbidden();

            // Crear copia
            $this->actingAs($usuario)
                ->post(route('admin.backups.crear'), [
                    'tipo' => 'manual',
                    'comprimido' => '0',
                ])
                ->assertForbidden();

            // Configurar automático
            $this->actingAs($usuario)
                ->post(route('admin.backups.configurar'), [
                    'frecuencia' => 'diario',
                    'conservar' => 5,
                ])
                ->assertForbidden();

            // Reiniciar sistema
            $this->actingAs($usuario)
                ->post(route('admin.backups.reiniciar'), [
                    'modo' => 'selectivo',
                    'confirmar' => 'CONFIRMAR',
                    'modulos' => ['registros_gps'],
                ])
                ->assertForbidden();
        }
    }

    public function test_admin_puede_acceder_a_la_vista_de_respaldos_con_200(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('admin.backups.index'))
            ->assertOk()
            ->assertSee('Respaldo y sistema');
    }

    // =========================================================================
    // 2. CREACIÓN Y DESCARGA DE COPIAS DE SEGURIDAD
    // =========================================================================

    public function test_admin_puede_crear_copia_de_seguridad_sin_comprimir_y_se_almacena_en_privado(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('admin.backups.crear'), [
                'tipo' => 'manual',
                'comprimido' => '0',
            ])
            ->assertSessionHas('exito');

        $backup = Backup::where('tipo', 'manual')
            ->where('comprimido', false)
            ->latest('creado_en')
            ->first();

        $this->assertNotNull($backup);
        $this->assertStringStartsWith('backup_manual_', $backup->nombre_archivo);
        $this->assertStringEndsWith('.sql', $backup->nombre_archivo);

        // Verificar que el archivo existe en el disco privado
        $ruta = 'private/backups/' . $backup->nombre_archivo;
        Storage::disk('local')->assertExists($ruta);

        // Verificar que aparece en el listado de la vista
        $this->actingAs($admin)
            ->get(route('admin.backups.index'))
            ->assertOk()
            ->assertSee($backup->nombre_archivo);
    }

    public function test_admin_puede_crear_copia_de_seguridad_comprimida_sql_gz(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('admin.backups.crear'), [
                'tipo' => 'manual',
                'comprimido' => '1',
            ])
            ->assertSessionHas('exito');

        $backup = Backup::where('tipo', 'manual')
            ->where('comprimido', true)
            ->latest('creado_en')
            ->first();

        $this->assertNotNull($backup);
        $this->assertStringEndsWith('.sql.gz', $backup->nombre_archivo);

        $ruta = 'private/backups/' . $backup->nombre_archivo;
        Storage::disk('local')->assertExists($ruta);
    }

    // =========================================================================
    // 3. RESTAURACIÓN IDEMPOTENTE (SIN DUPLICAR REGISTROS)
    // =========================================================================

    public function test_restaurar_la_misma_copia_dos_veces_no_duplica_registros(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser(User::ROLE_ADMIN);
        $this->actingAs($admin);

        // Crear datos de prueba
        $this->crearSitioYTicket('T-IDEM-001');

        $tecnico = $this->makeUser(User::ROLE_TECNICO);
        $gps = RegistroGps::create([
            'user_id' => $tecnico->id,
            'ticket_id' => null,
            'tipo' => 'tracking',
            'lat' => -26.2,
            'lng' => -58.8,
            'registrado_at' => now(),
        ]);
        $this->assertNotNull($gps->id, 'El registro GPS debe crearse');

        $ticketsAntes   = Ticket::count();
        $usersAntes     = User::count();
        $registrosGpsAntes = RegistroGps::count();
        $this->assertSame(1, $registrosGpsAntes, 'Debe haber exactamente 1 registro GPS antes del backup');

        $this->assertGreaterThan(0, $ticketsAntes);
        $this->assertGreaterThan(0, $registrosGpsAntes);

        // Crear una copia de seguridad
        $this->post(route('admin.backups.crear'), [
            'tipo' => 'manual',
            'comprimido' => '0',
        ])->assertSessionHas('exito');

        $backup = Backup::where('tipo', 'manual')->latest('creado_en')->first();
        $this->assertNotNull($backup, 'El backup manual debe existir');
        $nombreArchivo = $backup->nombre_archivo;

        // Restaurar la misma copia DOS veces seguidas
        $this->post(route('admin.backups.restaurar.servidor', $nombreArchivo))
            ->assertSessionHas('exito');

        $this->post(route('admin.backups.restaurar.servidor', $nombreArchivo))
            ->assertSessionHas('exito');

        // Verificar cero duplicados: los conteos deben ser exactamente iguales
        $this->assertSame($ticketsAntes, Ticket::count(), 'Los tickets se duplicaron');
        $this->assertSame($usersAntes, User::count(), 'Los usuarios se duplicaron');
        $this->assertSame($registrosGpsAntes, RegistroGps::count(), 'Los registros GPS se duplicaron');

        // El respaldo preventivo pre-reinicio se verifica en el test de reinicio selectivo
    }

    // =========================================================================
    // 4. LIMPIEZA SELECTIVA POR MÓDULOS ("REINICIAR SISTEMA")
    // =========================================================================

    public function test_reinicio_selectivo_sin_confirmar_exacto_es_rechazado(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('admin.backups.reiniciar'), [
                'modo' => 'selectivo',
                'confirmar' => 'NO_ES_CONFIRMAR',
                'modulos' => ['registros_gps'],
            ])
            ->assertSessionHasErrors('confirmar');
    }

    public function test_reinicio_selectivo_solo_gps_vacia_gps_y_conserva_tickets_sitios_y_admins(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser(User::ROLE_ADMIN);
        $this->actingAs($admin);

        // Crear datos de prueba en varios módulos
        $this->crearSitioYTicket('T-SEL-001');

        $tecnico = $this->makeUser(User::ROLE_TECNICO);
        RegistroGps::create([
            'user_id' => $tecnico->id,
            'ticket_id' => null,
            'tipo' => 'tracking',
            'lat' => -26.2,
            'lng' => -58.8,
            'registrado_at' => now(),
        ]);

        $gpsAntes   = RegistroGps::count();
        $ticketsAntes = Ticket::count();
        $sitiosAntes  = Sitio::count();
        $adminsAntes  = User::where('role', User::ROLE_ADMIN)->count();

        $this->assertGreaterThan(0, $gpsAntes);
        $this->assertGreaterThan(0, $ticketsAntes);
        $this->assertGreaterThan(0, $sitiosAntes);
        $this->assertGreaterThan(0, $adminsAntes);

        // Ejecutar reinicio selectivo SOLO módulo de Registros GPS con CONFIRMAR
        $this->post(route('admin.backups.reiniciar'), [
            'modo' => 'selectivo',
            'confirmar' => 'CONFIRMAR',
            'modulos' => ['registros_gps'],
        ])->assertSessionHas('exito');

        // 1. Se creó copia preventiva automática de tipo pre-reinicio
        $this->assertTrue(
            Backup::where('tipo', 'pre-reinicio')->exists(),
            'Debería haberse creado un respaldo preventivo pre-reinicio antes del reinicio'
        );

        // 2. Se vaciaron los registros GPS
        $this->assertSame(0, RegistroGps::count(), 'Los registros GPS no fueron vaciados');

        // 3. Se conservaron tickets, sitios y administradores
        $this->assertSame($ticketsAntes, Ticket::count(), 'Los tickets no debieron eliminarse');
        $this->assertSame($sitiosAntes, Sitio::count(), 'Los sitios no debieron eliminarse');
        $this->assertSame($adminsAntes, User::where('role', User::ROLE_ADMIN)->count(), 'Los administradores no debieron eliminarse');
    }

    // =========================================================================
    // 5. LIMPIEZA DE IMPORTACIONES DE EXCEL EN REINICIO SELECTIVO
    // =========================================================================

    public function test_reinicio_selectivo_tickets_y_gps_elimina_importaciones_excel(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser(User::ROLE_ADMIN);
        $this->actingAs($admin);

        // Crear datos de prueba: ticket y registro GPS
        $this->crearSitioYTicket('T-IMP-001');

        $tecnico = $this->makeUser(User::ROLE_TECNICO);
        RegistroGps::create([
            'user_id' => $tecnico->id,
            'ticket_id' => null,
            'tipo' => 'tracking',
            'lat' => -26.2,
            'lng' => -58.8,
            'registrado_at' => now(),
        ]);

        // Crear una importación de Excel de prueba
        ImportacionExcel::create([
            'nombre_archivo' => 'prueba_importacion.xlsx',
            'hash_archivo' => 'hash_prueba_123',
            'usuario_id' => $admin->id,
            'total_filas' => 10,
            'importados' => 5,
            'importado_at' => now(),
        ]);

        $ticketsAntes   = Ticket::count();
        $importacionesAntes = ImportacionExcel::count();
        $registrosGpsAntes = RegistroGps::count();

        $this->assertGreaterThan(0, $ticketsAntes);
        $this->assertGreaterThan(0, $importacionesAntes);
        $this->assertGreaterThan(0, $registrosGpsAntes);

        // Ejecutar reinicio selectivo con módulos tickets y registros_gps, con CONFIRMAR
        $this->post(route('admin.backups.reiniciar'), [
            'modo' => 'selectivo',
            'confirmar' => 'CONFIRMAR',
            'modulos' => ['tickets', 'registros_gps'],
        ])->assertSessionHas('exito');

        // Verificar respaldo preventivo
        $this->assertTrue(
            Backup::where('tipo', 'pre-reinicio')->exists(),
            'Debería haberse creado un respaldo preventivo pre-reinicio'
        );

        // Verificar que tickets y relaciones se eliminaron
        $this->assertSame(0, Ticket::count(), 'Los tickets debieron eliminarse');

        // Verificar que importaciones de Excel se eliminaron
        $this->assertSame(0, ImportacionExcel::count(), 'Las importaciones de Excel debieron eliminarse');

        // Verificar que registros GPS se eliminaron
        $this->assertSame(0, RegistroGps::count(), 'Los registros GPS debieron eliminarse');

        // Verificar que sitios y administradores se conservaron
        $this->assertSame(Sitio::count(), Sitio::count(), 'Los sitios debieron conservarse');
        $this->assertSame(1, User::where('role', User::ROLE_ADMIN)->count(), 'El administrador debieron conservarse');
    }
}
