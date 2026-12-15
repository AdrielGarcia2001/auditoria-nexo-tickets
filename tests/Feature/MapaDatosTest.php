<?php

namespace Tests\Feature;

use App\Models\RegistroGps;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapaDatosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
        ], $extra));
    }

    private function ticket(array $datos): Ticket
    {
        return Ticket::create(array_merge([
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket del tablero',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ], $datos));
    }

    private function gps(User $user, string $tipo, float $lat, float $lng, ?Ticket $ticket = null, ?string $cuando = null): RegistroGps
    {
        return RegistroGps::create([
            'user_id' => $user->id,
            'ticket_id' => $ticket?->id,
            'tipo' => $tipo,
            'lat' => $lat,
            'lng' => $lng,
            'registrado_at' => $cuando ? \Illuminate\Support\Carbon::parse($cuando) : now(),
        ]);
    }

    public function test_admin_ve_cuadrilla_conductor_y_acompanante_y_rutas(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $admin = $this->usuario(User::ROLE_ADMIN);
        $sitio = Sitio::create([
            'nombre' => 'Sitio Central',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'lat' => -26.18,
            'lng' => -58.17,
        ]);
        $conductor = $this->usuario(User::ROLE_TECNICO, ['name' => 'Conductor Uno', 'area' => 'mantenimiento']);
        $acompanante = $this->usuario(User::ROLE_TECNICO, ['name' => 'Acompanante Uno', 'area' => 'mantenimiento']);

        $ticket = $this->ticket(['numero_orden' => 'T-MAPA-1', 'sitio_id' => $sitio->id, 'mda' => 'MDA-1', 'calle' => 'Calle Una']);
        $ticket->tecnicos()->attach($conductor->id, ['asignado_por' => $admin->id]);
        $ticket->tecnicos()->attach($acompanante->id, ['asignado_por' => $admin->id]);

        $this->gps($conductor, 'check_in', -26.18, -58.17, $ticket, now()->subHour());
        $this->gps($conductor, 'tracking', -26.19, -58.18, $ticket, now()->subMinutes(30));

        $resp = $this->actingAs($admin)->getJson(route('mapa.datos'))->assertOk();

        $cuadrillas = $resp->json('cuadrillas');
        $this->assertCount(1, $cuadrillas);
        $c = $cuadrillas[0];
        $this->assertSame('Conductor Uno', $c['conductor']['nombre']);
        $this->assertSame('Acompanante Uno', $c['acompanante']['nombre']);
        $this->assertSame([[-26.18, -58.17]], $c['ruta_planificada']);
        $this->assertCount(2, $c['ruta_real']);
        $this->assertSame('T-MAPA-1', $c['paradas'][0]['numero_orden']);
        $this->assertNotNull($c['inicio']);
    }

    public function test_supervisor_solo_ve_cuadrillas_de_su_provincia_a36(): void
    {
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $admin = $this->usuario(User::ROLE_ADMIN);
        $conductor = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $formosa = $this->ticket(['numero_orden' => 'T-MAPA-FORMOSA']);
        $formosa->tecnicos()->attach($conductor->id, ['asignado_por' => $admin->id]);

        $chaco = $this->ticket([
            'numero_orden' => 'T-MAPA-CHACO',
            'provincia_codigo' => 'A32',
            'provincia_nombre' => 'CHACO',
            'importado_por' => $supervisor->id,
        ]);
        $chaco->tecnicos()->attach($conductor->id, ['asignado_por' => $admin->id]);

        $numeros = collect($this->actingAs($supervisor)->getJson(route('mapa.datos'))->assertOk()->json('cuadrillas'))
            ->flatMap(fn ($c) => array_column($c['paradas'], 'numero_orden'))
            ->all();

        $this->assertContains('T-MAPA-FORMOSA', $numeros);
        $this->assertNotContains('T-MAPA-CHACO', $numeros);
    }

    public function test_auditor_consulta_el_tablero_solo_lectura(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->actingAs($auditor)->getJson(route('mapa.datos'))->assertOk();

        // Sin permiso de registro GPS (create sigue denegado para auditor).
        $this->actingAs($auditor)->postJson('/gps/tracking', [
            'lat' => -26.18,
            'lng' => -58.17,
        ])->assertForbidden();
    }

    public function test_tecnico_no_accede_a_los_datos_del_tablero(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $this->actingAs($tecnico)->getJson(route('mapa.datos'))->assertForbidden();
    }

    public function test_capturado_at_se_conserva_y_duplicados_no_se_replican(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $capturado = now()->subMinutes(10)->toIso8601String();

        $this->actingAs($tecnico)->postJson('/gps/tracking', [
            'lat' => -26.18,
            'lng' => -58.17,
            'capturado_at' => $capturado,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame(1, RegistroGps::where('user_id', $tecnico->id)->count());
        $this->assertSame(
            \Illuminate\Support\Carbon::parse($capturado)->toDateTimeString(),
            RegistroGps::first()->registrado_at->toDateTimeString()
        );

        // Re-sincronizacion offline del mismo punto: duplicado ignorado.
        $this->actingAs($tecnico)->postJson('/gps/tracking', [
            'lat' => -26.18,
            'lng' => -58.17,
            'capturado_at' => $capturado,
        ])->assertOk()->assertJson(['ok' => true, 'duplicado' => true]);

        $this->assertSame(1, RegistroGps::where('user_id', $tecnico->id)->count());
    }

    // ===== Baja definitiva: fuera de datos y posiciones =====

    private function baja(array $extra = []): User
    {
        return $this->usuario(User::ROLE_TECNICO, array_merge([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'area' => 'mantenimiento',
        ], $extra));
    }

    public function test_baja_definitiva_no_aparece_en_datos_ni_posiciones(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $baja = $this->baja();
        $activo = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $t1 = $this->ticket(['numero_orden' => 'T-MAPA-BAJA']);
        $t1->tecnicos()->attach($baja->id, ['asignado_por' => $admin->id]);
        $t2 = $this->ticket(['numero_orden' => 'T-MAPA-ACTIVO']);
        $t2->tecnicos()->attach($activo->id, ['asignado_por' => $admin->id]);
        $this->gps($baja, 'tracking', -26.18, -58.17);
        $this->gps($activo, 'tracking', -26.19, -58.18);

        $idsDatos = collect($this->actingAs($admin)->getJson(route('mapa.datos'))->assertOk()->json('cuadrillas'))
            ->flatMap(fn ($c) => [$c['conductor']['id'], $c['acompanante']['id'] ?? null])->filter()->all();
        $this->assertContains($activo->id, $idsDatos);
        $this->assertNotContains($baja->id, $idsDatos);

        $this->actingAs($admin)->getJson(route('gps.posiciones'))
            ->assertOk()
            ->assertJsonFragment(['user_id' => $activo->id])
            ->assertJsonMissing(['user_id' => $baja->id]);
    }

    public function test_baja_legacy_con_activo_en_true_tampoco_aparece(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $legacy = $this->baja(['activo' => true]); // contradictorio: activo=true pero estado=baja
        $t = $this->ticket(['numero_orden' => 'T-MAPA-LEGACY']);
        $t->tecnicos()->attach($legacy->id, ['asignado_por' => $admin->id]);
        $this->gps($legacy, 'tracking', -26.18, -58.17);

        $idsDatos = collect($this->actingAs($admin)->getJson(route('mapa.datos'))->assertOk()->json('cuadrillas'))
            ->flatMap(fn ($c) => [$c['conductor']['id'], $c['acompanante']['id'] ?? null])->filter()->all();
        $this->assertNotContains($legacy->id, $idsDatos);

        $this->actingAs($admin)->getJson(route('gps.posiciones'))
            ->assertOk()->assertJsonMissing(['user_id' => $legacy->id]);
    }

    // ===== Asignacion desde el mapa =====

    public function test_asignar_desde_mapa_actualiza_las_cuadrillas(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $t1 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Cond Uno', 'area' => 'mantenimiento']);
        $t2 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Acomp Dos', 'area' => 'mantenimiento']);
        $ticket = $this->ticket(['numero_orden' => 'T-MAPA-ASIGNAR']);

        $respuesta = $this->actingAs($admin)->postJson(route('mapa.asignar'), [
            'ticket_id' => $ticket->id,
            'tecnico_ids' => [$t1->id, $t2->id],
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertTrue($ticket->tecnicos()->whereKey($t1->id)->exists());
        $this->assertTrue($ticket->tecnicos()->whereKey($t2->id)->exists());

        $numeros = collect($respuesta->json('datos.cuadrillas'))
            ->flatMap(fn ($c) => array_column($c['paradas'], 'numero_orden'))->all();
        $this->assertContains('T-MAPA-ASIGNAR', $numeros);
    }

    public function test_asignar_desde_mapa_rechaza_auditor_y_ticket_fuera_de_alcance(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $tec = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $ticket = $this->ticket(['numero_orden' => 'T-MAPA-ASIGNAR-2']);

        $this->actingAs($auditor)->postJson(route('mapa.asignar'), [
            'ticket_id' => $ticket->id, 'tecnico_ids' => [$tec->id],
        ])->assertForbidden();

        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $ticketChaco = $this->ticket(['numero_orden' => 'T-MAPA-CHACO', 'provincia_codigo' => 'A32', 'provincia_nombre' => 'CHACO']);
        $this->actingAs($supervisor)->postJson(route('mapa.asignar'), [
            'ticket_id' => $ticketChaco->id, 'tecnico_ids' => [$tec->id],
        ])->assertForbidden();
    }

    public function test_asignar_desde_mapa_rechaza_tecnico_en_baja(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $baja = $this->baja();
        $ticket = $this->ticket(['numero_orden' => 'T-MAPA-ASIGNAR-3']);

        $this->actingAs($admin)->postJson(route('mapa.asignar'), [
            'ticket_id' => $ticket->id, 'tecnico_ids' => [$baja->id],
        ])->assertStatus(422);

        $this->assertFalse($ticket->tecnicos()->whereKey($baja->id)->exists());
    }

    public function test_busqueda_de_tickets_encuentra_por_numero_aunque_sea_de_otra_fecha_y_cerrado(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $viejo = $this->ticket([
            'numero_orden' => '400000101183',
            'estado_workflow' => Ticket::CERRADO,
            'fecha_entrada' => '2026-10-02',
        ]);

        // Sin busqueda: solo abiertos del dia (default hoy) -> no aparece.
        $sinBusqueda = $this->actingAs($admin)->getJson(route('mapa.tickets'))->assertOk();
        $sinBusqueda->assertJsonMissing(['id' => $viejo->id]);

        // Con busqueda por numero: aparece aunque sea de otra fecha y este cerrado.
        $this->actingAs($admin)
            ->getJson(route('mapa.tickets', ['buscar' => '400000101183']))
            ->assertOk()
            ->assertJsonFragment(['id' => $viejo->id, 'numero_orden' => '400000101183']);
    }

    public function test_tickets_disponibles_sin_busqueda_solo_del_dia_y_no_cerrados(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $hoyNuevo = $this->ticket(['numero_orden' => 'T-HOY-OK']);
        $hoyCerrado = $this->ticket(['numero_orden' => 'T-HOY-CERRADO', 'estado_workflow' => Ticket::CERRADO]);
        $ayerNuevo = $this->ticket(['numero_orden' => 'T-AYER', 'fecha_entrada' => now()->subDay()->toDateString()]);

        $ids = collect($this->actingAs($admin)->getJson(route('mapa.tickets'))->assertOk()->json('tickets'))
            ->pluck('id')->all();

        $this->assertContains($hoyNuevo->id, $ids);
        $this->assertNotContains($hoyCerrado->id, $ids);
        $this->assertNotContains($ayerNuevo->id, $ids);
    }

    public function test_asignar_devuelve_gira_consolidada_cuando_la_fecha_difiere_del_filtro(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $tec = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $ticket = $this->ticket(['numero_orden' => 'T-MAPA-FECHA', 'fecha_entrada' => '2026-10-02']);

        $respuesta = $this->actingAs($admin)->postJson(route('mapa.asignar'), [
            'ticket_id' => $ticket->id,
            'tecnico_ids' => [$tec->id],
            'fecha' => '2026-12-15', // filtro actual de la vista: otro dia
        ])->assertOk()->assertJson(['ok' => true]);

        // Si el ticket asignado es de otra fecha que la filtrada, la respuesta
        // pasa a modo Todas (fecha null): la gira consolidada no pierde paradas.
        $this->assertNull($respuesta->json('datos.fecha'));
        $this->assertSame($ticket->id, $respuesta->json('ticket_id'));
        $numeros = collect($respuesta->json('datos.cuadrillas'))
            ->flatMap(fn ($c) => array_column($c['paradas'], 'numero_orden'))->all();
        $this->assertContains('T-MAPA-FECHA', $numeros);
    }

    public function test_asignar_segundo_ticket_de_otra_fecha_conserva_la_parada_existente(): void
    {
        // Escenario exacto: la vista esta filtrando por AYER (sin tocar Todas),
        // la cuadrilla ya tiene T-GIRA-1 (ayer) y se le suma T-GIRA-2 (hoy).
        $admin = $this->usuario(User::ROLE_ADMIN);
        $t1 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Cond Uno', 'area' => 'mantenimiento']);
        $t2 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Acomp Dos', 'area' => 'mantenimiento']);

        $primero = $this->ticket([
            'numero_orden' => 'T-GIRA-1',
            'fecha_entrada' => now()->subDay()->toDateString(),
        ]);
        $primero->tecnicos()->attach($t1->id, ['asignado_por' => $admin->id]);
        $primero->tecnicos()->attach($t2->id, ['asignado_por' => $admin->id]);

        $segundo = $this->ticket(['numero_orden' => 'T-GIRA-2']); // hoy

        $respuesta = $this->actingAs($admin)->postJson(route('mapa.asignar'), [
            'ticket_id' => $segundo->id,
            'tecnico_ids' => [$t1->id, $t2->id],
            'fecha' => now()->subDay()->toDateString(), // vista filtrando el dia de la parada 1, NO en Todas
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertNull($respuesta->json('datos.fecha'), 'Debe consolidar en modo Todas para no perder la parada 1.');

        $grupo = collect($respuesta->json('datos.cuadrillas'))
            ->first(fn ($c) => collect($c['paradas'])->contains('numero_orden', 'T-GIRA-2'));
        $this->assertNotNull($grupo);
        // Orden consistente del timeline: 1 = existente (ayer), 2 = agregado (hoy).
        $this->assertSame(['T-GIRA-1', 'T-GIRA-2'], array_column($grupo['paradas'], 'numero_orden'));
    }

    public function test_filtro_area_incluye_sin_area_como_cuadrilla_y_limpieza_sin_gps(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $sinArea = $this->usuario(User::ROLE_TECNICO, ['area' => null]);
        $limpieza = $this->usuario(User::ROLE_TECNICO, ['area' => 'limpieza']);
        $t1 = $this->ticket(['numero_orden' => 'T-MAPA-SINAREA']);
        $t1->tecnicos()->attach($sinArea->id, ['asignado_por' => $admin->id]);
        $t2 = $this->ticket(['numero_orden' => 'T-MAPA-LIMP-SIN-GPS']);
        $t2->tecnicos()->attach($limpieza->id, ['asignado_por' => $admin->id]);
        // La de limpieza no tiene ningun GPS hoy: igual debe verse en su filtro.

        $idsMantenimiento = collect($this->actingAs($admin)->getJson(route('mapa.datos', ['area' => 'mantenimiento']))->assertOk()->json('cuadrillas'))
            ->pluck('conductor.id')->all();
        $this->assertContains($sinArea->id, $idsMantenimiento);
        $this->assertNotContains($limpieza->id, $idsMantenimiento);

        $idsLimpieza = collect($this->actingAs($admin)->getJson(route('mapa.datos', ['area' => 'limpieza']))->assertOk()->json('cuadrillas'))
            ->pluck('conductor.id')->all();
        $this->assertContains($limpieza->id, $idsLimpieza);
        $this->assertNotContains($sinArea->id, $idsLimpieza);
    }

    public function test_datos_sin_fecha_devuelve_todas_las_giras_activas(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $t1 = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $t2 = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $t3 = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $ayer = $this->ticket(['numero_orden' => 'T-TODAS-AYER', 'fecha_entrada' => now()->subDay()->toDateString()]);
        $ayer->tecnicos()->attach($t1->id, ['asignado_por' => $admin->id]);
        $hoy = $this->ticket(['numero_orden' => 'T-TODAS-HOY']);
        $hoy->tecnicos()->attach($t2->id, ['asignado_por' => $admin->id]);
        $cerrado = $this->ticket(['numero_orden' => 'T-TODAS-CERRADO', 'estado_workflow' => Ticket::CERRADO]);
        $cerrado->tecnicos()->attach($t3->id, ['asignado_por' => $admin->id]);

        $numeros = collect($this->actingAs($admin)->getJson(route('mapa.datos', ['fecha' => '']))->assertOk()->json('cuadrillas'))
            ->flatMap(fn ($c) => array_column($c['paradas'], 'numero_orden'))->all();

        $this->assertContains('T-TODAS-AYER', $numeros);
        $this->assertContains('T-TODAS-HOY', $numeros);
        $this->assertNotContains('T-TODAS-CERRADO', $numeros);
    }

    public function test_asignar_segundo_ticket_misma_cuadrilla_mantiene_ambas_paradas(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $t1 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Cond Uno', 'area' => 'mantenimiento']);
        $t2 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Acomp Dos', 'area' => 'mantenimiento']);

        $primero = $this->ticket(['numero_orden' => 'T-GIRA-1', 'fecha_entrada' => now()->subDay()->toDateString()]);
        $primero->tecnicos()->attach($t1->id, ['asignado_por' => $admin->id]);
        $primero->tecnicos()->attach($t2->id, ['asignado_por' => $admin->id]);

        $segundo = $this->ticket(['numero_orden' => 'T-GIRA-2']);

        $respuesta = $this->actingAs($admin)->postJson(route('mapa.asignar'), [
            'ticket_id' => $segundo->id,
            'tecnico_ids' => [$t1->id, $t2->id],
            'fecha' => '', // vista en modo "Todas"
        ])->assertOk()->assertJson(['ok' => true]);

        $grupo = collect($respuesta->json('datos.cuadrillas'))
            ->first(fn ($c) => collect($c['paradas'])->contains('numero_orden', 'T-GIRA-2'));

        $this->assertNotNull($grupo, 'La cuadrilla asignada debe aparecer en los datos devueltos.');
        $numeros = array_column($grupo['paradas'], 'numero_orden');
        $this->assertContains('T-GIRA-1', $numeros);
        $this->assertContains('T-GIRA-2', $numeros);
        $this->assertTrue($segundo->tecnicos()->whereKey($t1->id)->exists());
        $this->assertTrue($segundo->tecnicos()->whereKey($t2->id)->exists());
    }

    public function test_quitar_parada_desasigna_el_ticket_y_actualiza_la_cuadrilla(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $t1 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Cond Uno', 'area' => 'mantenimiento']);
        $t2 = $this->usuario(User::ROLE_TECNICO, ['name' => 'Acomp Dos', 'area' => 'mantenimiento']);

        $primero = $this->ticket(['numero_orden' => 'T-QUITA-1']);
        $primero->tecnicos()->attach($t1->id, ['asignado_por' => $admin->id]);
        $primero->tecnicos()->attach($t2->id, ['asignado_por' => $admin->id]);
        $segundo = $this->ticket(['numero_orden' => 'T-QUITA-2']);
        $segundo->tecnicos()->attach($t1->id, ['asignado_por' => $admin->id]);
        $segundo->tecnicos()->attach($t2->id, ['asignado_por' => $admin->id]);

        $respuesta = $this->actingAs($admin)->postJson(route('mapa.desasignar'), [
            'ticket_id' => $primero->id,
            'fecha' => '',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertFalse($primero->tecnicos()->whereKey($t1->id)->exists());
        $this->assertFalse($primero->tecnicos()->whereKey($t2->id)->exists());
        $this->assertTrue($segundo->tecnicos()->whereKey($t1->id)->exists());

        $numeros = collect($respuesta->json('datos.cuadrillas'))
            ->flatMap(fn ($c) => array_column($c['paradas'], 'numero_orden'))->all();
        $this->assertNotContains('T-QUITA-1', $numeros);
        $this->assertContains('T-QUITA-2', $numeros);
    }

    public function test_quitar_parada_respeta_el_alcance_del_supervisor(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $tec = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $ticketChaco = $this->ticket(['numero_orden' => 'T-QUITA-CHACO', 'provincia_codigo' => 'A32', 'provincia_nombre' => 'CHACO']);
        $ticketChaco->tecnicos()->attach($tec->id, ['asignado_por' => $admin->id]);

        $this->actingAs($supervisor)->postJson(route('mapa.desasignar'), [
            'ticket_id' => $ticketChaco->id,
        ])->assertForbidden();

        $this->assertTrue($ticketChaco->tecnicos()->whereKey($tec->id)->exists());
    }

    public function test_evento_gps_se_publica_en_el_canal_del_auditor(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $tecnico = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $evento = new \App\Events\NuevaPosicionGps(
            userId: $tecnico->id, nombre: $tecnico->name, area: 'mantenimiento',
            lat: -26.18, lng: -58.17, ticketId: null, tipo: 'tracking',
            registradoAt: now()->toIso8601String(),
        );
        $canales = array_map(fn ($ch) => $ch->name, $evento->broadcastOn());
        $this->assertContains('private-mapa.vivo.auditor', $canales);

        // El canal autoriza solo a auditores activos.
        $ref = new \ReflectionProperty(app(\Illuminate\Broadcasting\BroadcastManager::class)->driver(), 'channels');
        $ref->setAccessible(true);
        $closures = $ref->getValue(app(\Illuminate\Broadcasting\BroadcastManager::class)->driver());
        $this->assertArrayHasKey('mapa.vivo.auditor', $closures);
        $this->assertTrue($closures['mapa.vivo.auditor']($auditor));
        $this->assertFalse($closures['mapa.vivo.auditor']($tecnico));
    }
}
