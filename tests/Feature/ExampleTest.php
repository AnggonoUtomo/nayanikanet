<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_unmatched_web_route_shares_the_configured_application_name(): void
    {
        config(['app.name' => 'Aplikasi Uji Kesalahan']);

        $this->get('/halaman-yang-tidak-terdaftar')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('System/Errors/Http')
                ->where('status', 404)->where('appName', 'Aplikasi Uji Kesalahan'));
    }

    public function test_the_initial_page_uses_a_named_route_and_indonesian_content(): void
    {
        config(['app.name' => 'Aplikasi Uji Turunan']);
        $this->assertTrue(Route::has('home'));

        $this->get(route('home', absolute: false))
            ->assertOk()
            ->assertSee('lang="id"', escape: false)
            ->assertInertia(fn (Assert $page) => $page->component('System/Welcome')->where('appName', 'Aplikasi Uji Turunan')->has('ziggy.routes.home'));
    }

    public function test_only_approved_identity_api_routes_are_exposed(): void
    {
        $routes = collect(Route::getRoutes());

        $api = $routes->filter(fn ($route) => str_starts_with($route->uri(), 'api/') && str_starts_with($route->getActionName(), 'App\\Modules\\System\\Identity\\Http\\Api\\'))->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())->values()->all();
        $this->assertSame(['GET|HEAD api/v1/me', 'GET|HEAD api/v1/auth/tokens', 'POST api/v1/auth/tokens', 'DELETE api/v1/auth/tokens/{token}'], $api);
        $this->get('/register')->assertNotFound();
    }

    public function test_only_approved_foundation_api_routes_are_exposed(): void
    {
        // Acuan independen: 20 operasi pada kontrak OpenAPI fondasi yang diadopsi.
        $expected = [
            'GET|HEAD api/v1/me', 'PATCH api/v1/me',
            'GET|HEAD api/v1/auth/tokens', 'POST api/v1/auth/tokens', 'DELETE api/v1/auth/tokens/{token}',
            'GET|HEAD api/v1/users', 'POST api/v1/users', 'GET|HEAD api/v1/users/{user}', 'PATCH api/v1/users/{user}',
            'GET|HEAD api/v1/roles', 'GET|HEAD api/v1/roles/{role}',
            'GET|HEAD api/v1/permissions', 'GET|HEAD api/v1/permissions/effective',
            'GET|HEAD api/v1/settings',
            'GET|HEAD api/v1/audit-logs', 'GET|HEAD api/v1/audit-logs/{log}',
            'GET|HEAD api/v1/login-logs', 'GET|HEAD api/v1/login-logs/{log}',
            'GET|HEAD api/v1/modules', 'GET|HEAD api/v1/health',
        ];
        $actual = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'api/') && str_starts_with($route->getActionName(), 'App\\Modules\\System\\'))
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())->values()->all();
        sort($expected);
        sort($actual);
        $this->assertSame($expected, $actual);
    }
}
