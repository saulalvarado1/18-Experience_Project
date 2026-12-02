<?php

namespace Tests\Feature;

use Tests\TestCase;

class HttpsDeploymentTest extends TestCase
{
    public function test_proxy_autorizado_conserva_https_dominio_publico_y_cookie_segura(): void
    {
        config(['trustedproxy.proxies' => ['10.20.30.40'], 'session.secure' => true]);
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get('http://app.example.com/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443']);
        $response->assertOk()->assertSee('action="https://app.example.com/login"', false)
            ->assertDontSee('http://localhost');
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
    }

    public function test_cliente_no_autorizado_no_puede_suplantar_https_ni_host_del_proxy(): void
    {
        config(['trustedproxy.proxies' => ['10.20.30.40']]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.41'])
            ->get('http://app.example.com/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'evil.example'])
            ->assertOk()->assertSee('action="http://app.example.com/login"', false)->assertDontSee('evil.example');
    }

    public function test_sin_proxies_configurados_se_conserva_el_acceso_local(): void
    {
        config(['trustedproxy.proxies' => []]);
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('http://localhost:8000/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()->assertSee('action="http://localhost:8000/login"', false);
    }
}
