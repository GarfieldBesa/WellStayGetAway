<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_loads_storefront_or_redirects_and_admin_login_renders(): void
    {
        $rootResponse = $this->get('/');
        $this->assertContains($rootResponse->getStatusCode(), [200, 302]);

        $this->get('/admin/login')->assertOk()->assertSee('Property Management System');
    }
}
