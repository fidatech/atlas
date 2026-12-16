<?php

namespace Tests\Feature;

use Tests\TestCase;

class CentralRoutesTest extends TestCase
{
    public function test_central_home_goes_to_the_control_panel(): void
    {
        $this->get('http://localhost/')->assertRedirect('/admin');
        $this->get('http://localhost/admin')->assertRedirect();
        $this->get('http://localhost/admin/login')->assertOk()->assertSee('Atlas');
    }
}
