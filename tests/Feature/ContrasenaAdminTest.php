<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContrasenaAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_esta_exento_del_cambio_obligatorio(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password_cambiado' => false,
        ]);

        $this->assertFalse($admin->necesitaCambiarPassword());
    }

    public function test_supervisor_si_debe_cambiar_al_primer_login(): void
    {
        $supervisor = User::factory()->create([
            'role' => User::ROLE_SUPERVISOR,
            'password_cambiado' => false,
        ]);

        $this->assertTrue($supervisor->necesitaCambiarPassword());
    }

    public function test_login_admin_con_password_cambiado_false_va_al_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => 'password',
            'activo' => true,
            'password_cambiado' => false,
        ]);

        $this->post(route('login.post'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }
}
