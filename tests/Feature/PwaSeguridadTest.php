<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
            'password' => 'password',
        ]);
    }

    private function leer(string $relativePath): string
    {
        return (string) file_get_contents(base_path($relativePath));
    }

    public function test_service_worker_no_precachea_paginas_autenticadas(): void
    {
        $sw = $this->leer('public/sw.js');

        $this->assertStringNotContainsString("'/dashboard'", $sw);
        $this->assertStringNotContainsString('"/dashboard"', $sw);
        $this->assertStringNotContainsString("caches.match('/dashboard')", $sw);
        $this->assertStringContainsString('nexo-v2', $sw);
        $this->assertStringContainsString('/offline.html', $sw);
    }

    public function test_service_worker_no_cachea_navegaciones(): void
    {
        $sw = $this->leer('public/sw.js');

        $inicio = strpos($sw, "event.request.mode === 'navigate'");
        $this->assertNotFalse($inicio);
        $fin = strpos($sw, "assets de vite", $inicio);
        $bloqueNavegacion = substr($sw, $inicio, $fin - $inicio);

        $this->assertStringNotContainsString('.put(', $bloqueNavegacion);
        $this->assertStringContainsString("caches.match('/offline.html')", $bloqueNavegacion);
    }

    public function test_service_worker_no_reproduce_solicitudes_en_background_sync(): void
    {
        $sw = $this->leer('public/sw.js');

        $this->assertStringNotContainsString('item.url', $sw);
        $this->assertStringNotContainsString('sincronizarCola', $sw);
        $this->assertStringContainsString('NEXO_SYNC', $sw);
        $this->assertStringContainsString('postMessage', $sw);
    }

    public function test_service_worker_purga_cache_legada_al_activar(): void
    {
        $sw = $this->leer('public/sw.js');

        $this->assertStringContainsString('CACHES_VIGENTES', $sw);
        $this->assertStringContainsString('caches.delete(k)', $sw);
        $this->assertStringContainsString('NEXO_PURGE_PRIVATE', $sw);
    }

    public function test_pagina_offline_publica_existe_sin_datos_privados(): void
    {
        $html = $this->leer('public/offline.html');

        $this->assertStringContainsString('Sin conexión', $html);
        $this->assertStringNotContainsString('csrf', strtolower($html));
        $this->assertStringNotContainsString('auth()->id', $html);
    }

    public function test_cola_offline_aisla_por_owner_id_sin_guardar_headers(): void
    {
        $js = $this->leer('resources/js/offline.js');

        $this->assertStringContainsString('owner_id', $js);
        $this->assertStringContainsString('__nexoUserId', $js);
        $this->assertStringContainsString('__nexoOfflineValidUntil', $js);
        // Nunca se persisten los headers de la accion (incluye el CSRF token)
        $this->assertStringNotContainsString('headers: accion.headers', $js);
        $this->assertStringNotContainsString('headers: opciones.headers', $js);
    }

    public function test_cola_offline_solo_sincroniza_items_propios_y_corta_ante_redirect(): void
    {
        $js = $this->leer('resources/js/offline.js');

        $this->assertStringContainsString('item.owner_id !== ownerId', $js);
        $this->assertStringContainsString('resp.redirected', $js);
        $this->assertStringContainsString('cerrarSesionLocal', $js);
        $this->assertStringContainsString('content-type', $js);
    }

    public function test_layout_inyecta_usuario_y_vigencia_desde_el_servidor(): void
    {
        $usuario = $this->usuario(User::ROLE_TECNICO);

        $response = $this->actingAs($usuario)
            ->get(route('dashboard'))
            ->assertOk();

        $contenido = (string) $response->getContent();

        $this->assertStringContainsString('window.__nexoUserId = '.$usuario->id, $contenido);
        $this->assertStringContainsString('window.__nexoOfflineValidUntil', $contenido);
        $this->assertStringContainsString('form-logout', $contenido);
        $this->assertStringContainsString('cerrarSesionLocal', $contenido);
    }

    public function test_pagina_autenticada_declara_cache_privada(): void
    {
        $usuario = $this->usuario(User::ROLE_TECNICO);

        $response = $this->actingAs($usuario)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertStringContainsString('private', (string) $response->headers->get('cache-control'));
    }

    public function test_logout_sigue_funcionando(): void
    {
        $usuario = $this->usuario(User::ROLE_TECNICO);

        $this->actingAs($usuario)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_usuario_desactivado_no_puede_sincronizar_operaciones(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $tecnico->update(['activo' => false]);

        $this->actingAs($tecnico)
            ->postJson(route('gps.tracking'), ['lat' => -26.18, 'lng' => -58.17])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('registros_gps', 0);
    }
}
