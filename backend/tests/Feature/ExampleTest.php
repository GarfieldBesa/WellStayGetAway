<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_admin_portal_and_login_renders(): void
    {
        $this->get('/')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/login')->assertOk()->assertSee('Property Management System');
    }
}
