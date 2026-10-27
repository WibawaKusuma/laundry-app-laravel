<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantRoutingTest extends TestCase
{
    public function test_tenant_domain_resolves_and_renders()
    {
        $response = $this->get('http://islaundry.localhost/');

        $response->assertRedirect(route('pos.index'));
    }
}
