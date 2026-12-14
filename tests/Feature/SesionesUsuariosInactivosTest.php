<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionProperty;
use Tests\TestCase;

class SesionesUsuariosInactivosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, bool $activo = true, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => $activo,
            'password_cambiado' => true,
            'password' => 'password',
        ], $extra));
    }

    /** Closures realmente registradas por routes/channels.php en el driver activo. */
    private function canalesRegistrados(): array
    {
        $manager = app(BroadcastManager::class);
        $driver = $manager->driver();

        $propiedad = new ReflectionProperty($driver, 'channels');
        $propiedad->setAccessible(true);

        return $propiedad->getValue($driver);
    }

    public function test_usuario_activo_puede_usar_el_sistema(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_usuario_inactivo_no_puede_iniciar_sesion(): void
    {
        $usuario = $this->usuario(User::ROLE_TECNICO, activo: false);

        $this->post(route('login.post'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sesion_iniciada_antes_de_desactivar_pierde_acceso(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->get(route('dashboard'))
            ->assertOk();

        // El administrador desactiva la cuenta con la sesion ya iniciada
        $tecnico->update(['activo' => false]);

        $this->actingAs($tecnico)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_solicitud_http_posterior_a_desactivacion_es_rechazada(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $tecnico->update(['activo' => false]);

        $this->actingAs($tecnico)
            ->postJson(route('gps.tracking'), ['lat' => -26.18, 'lng' => -58.17])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_middleware_rechaza_usuario_desactivado_en_solicitud_livewire(): void
    {
        // Livewire::test() deshabilita el middleware del arnes de pruebas en
        // solicitudes subsecuentes (RequestBroker::temporarilyDisable...),
        // por lo que el middleware se invoca directamente con una solicitud
        // equivalente a POST /livewire/update.
        $admin = $this->usuario(User::ROLE_ADMIN);
        $admin->update(['activo' => false]);

        $this->actingAs($admin);

        $request = \Illuminate\Http\Request::create('/livewire/update', 'POST');
        $session = app('session.store');
        $session->start();
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $admin);

        $middleware = new \App\Http\Middleware\EnsureActiveUser;
        $response = $middleware->handle($request, fn ($req) => response('ok'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        $this->assertGuest();
    }

    public function test_rutas_web_y_livewire_incluyen_el_middleware_de_usuario_activo(): void
    {
        $router = app('router');

        // El grupo "web" (el que usa la ruta de actualizacion de Livewire)
        // incluye el middleware de revalidacion de usuario activo.
        $grupoWeb = $router->getMiddlewareGroups()['web'] ?? [];
        $this->assertContains(
            \App\Http\Middleware\EnsureActiveUser::class,
            $grupoWeb
        );

        $livewire = $router->getRoutes()->getByName('default-livewire.update');
        $this->assertContains('web', $livewire->middleware());

        $dashboard = $router->getRoutes()->getByName('dashboard');
        $this->assertContains('web', $dashboard->middleware());
    }

    public function test_usuario_desactivado_no_puede_autenticar_canal_privado(): void
    {
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $supervisor->update(['activo' => false]);

        $canales = $this->canalesRegistrados();

        $this->assertFalse($canales['mapa.vivo.supervisor.{id}']($supervisor, $supervisor->id));
        $this->assertFalse($canales['mapa.vivo.user.{id}']($supervisor, $supervisor->id));
        $this->assertFalse($canales['App.Models.User.{id}']($supervisor, $supervisor->id));
    }

    public function test_endpoint_broadcasting_rechaza_usuario_desactivado(): void
    {
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $supervisor->update(['activo' => false]);

        $this->actingAs($supervisor)
            ->post('/broadcasting/auth', [
                'socket_id' => '123.456',
                'channel_name' => 'private-mapa.vivo.supervisor.'.$supervisor->id,
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_puede_seguir_administrando_usuarios_y_reactivar(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $tecnico = $this->usuario(User::ROLE_TECNICO, activo: false, extra: [
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
        ]);

        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('usuarios.reactivar', $tecnico))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $tecnico->id,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
        ]);
    }

    public function test_usuario_reactivado_puede_iniciar_sesion_nuevamente(): void
    {
        $usuario = $this->usuario(User::ROLE_TECNICO, activo: false);
        $usuario->update(['activo' => true]);

        $this->post(route('login.post'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_no_hay_bucle_de_redireccion_tras_invalidar_sesion(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $tecnico->update(['activo' => false]);

        $this->actingAs($tecnico)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        // La pagina de login responde 200 para el visitante ya deslogueado
        $this->get(route('login'))
            ->assertOk();
    }

    public function test_rutas_publicas_siguen_funcionando(): void
    {
        $this->get(route('landing'))->assertOk();
        $this->get(route('login'))->assertOk();
    }
}
