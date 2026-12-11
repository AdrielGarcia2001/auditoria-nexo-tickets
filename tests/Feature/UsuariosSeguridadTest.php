<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    public function test_admin_puede_listar_usuarios(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk();
    }

    public function test_tecnico_no_puede_listar_usuarios(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->get(route('usuarios.index'))
            ->assertForbidden();
    }

    public function test_supervisor_no_puede_listar_usuarios(): void
    {
        $supervisor = $this->user(User::ROLE_SUPERVISOR);

        $this->actingAs($supervisor)
            ->get(route('usuarios.index'))
            ->assertForbidden();
    }

    public function test_admin_puede_acceder_al_formulario_crear(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('usuarios.crear'))
            ->assertOk();
    }

    public function test_tecnico_no_puede_acceder_al_formulario_crear(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->get(route('usuarios.crear'))
            ->assertForbidden();
    }

    public function test_admin_puede_crear_usuario(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Nuevo Usuario',
                'email' => 'nuevo@nexo.com',
                'role' => User::ROLE_TECNICO,
                'area' => 'mantenimiento',
                'telefono' => '12345678',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'nuevo@nexo.com']);
    }

    public function test_tecnico_no_puede_crear_usuario(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->post(route('usuarios.store'), [
                'name' => 'Nuevo Usuario',
                'email' => 'nuevo@nexo.com',
                'role' => User::ROLE_TECNICO,
            ])
            ->assertForbidden();
    }

    public function test_admin_puede_alternar_activo(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $usuario = $this->user(User::ROLE_TECNICO);

        $this->actingAs($admin)
            ->post(route('usuarios.alternar', $usuario))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'activo' => false]);
    }

    public function test_tecnico_no_puede_alternar_activo(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);
        $usuario = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->post(route('usuarios.alternar', $usuario))
            ->assertForbidden();
    }

    public function test_admin_puede_acceder_a_zonas(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $supervisor = $this->user(User::ROLE_SUPERVISOR);

        $this->actingAs($admin)
            ->get(route('usuarios.zonas', $supervisor))
            ->assertOk();
    }

    public function test_tecnico_no_puede_acceder_a_zonas(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);
        $supervisor = $this->user(User::ROLE_SUPERVISOR);

        $this->actingAs($tecnico)
            ->get(route('usuarios.zonas', $supervisor))
            ->assertForbidden();
    }

    public function test_admin_puede_guardar_zonas(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $supervisor = $this->user(User::ROLE_SUPERVISOR);

        $this->actingAs($admin)
            ->post(route('usuarios.zonas.store', $supervisor), [
                'zonas' => [],
                'tecnicos' => [],
            ])
            ->assertRedirect();
    }

    public function test_tecnico_no_puede_guardar_zonas(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);
        $supervisor = $this->user(User::ROLE_SUPERVISOR);

        $this->actingAs($tecnico)
            ->post(route('usuarios.zonas.store', $supervisor), [
                'zonas' => [],
                'tecnicos' => [],
            ])
            ->assertForbidden();
    }

    public function test_usuario_no_autenticado_no_puede_listar_usuarios(): void
    {
        $this->get(route('usuarios.index'))
            ->assertRedirect(); // Redirige a login por middleware auth
    }
}
