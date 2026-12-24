<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CentralDomainLockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['tenancy.central_domains' => ['localhost']]);
    }

    public function test_superadmin_opens_on_central_domain(): void
    {
        $this->get('http://localhost/superadmin/login')->assertOk();
        $this->get('http://localhost/superadmin/dashboard')->assertRedirect('http://localhost/superadmin/login');
    }

    public function test_every_superadmin_route_is_hidden_on_tenant_domain(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'superadmin'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $uri = str_replace('{id}', '1', $route->uri());
            $this->call($route->methods()[0], "http://islaundry.localhost/{$uri}")->assertNotFound();
        }
    }
}
