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

    public function test_dari_is_the_default_language_and_can_be_changed(): void
    {
        $this->get('http://localhost/admin/login')->assertSee('lang="fa" dir="rtl"', false);
        $this->get('http://localhost/language/en')->assertRedirect();
        $this->get('http://localhost/admin/login')->assertSee('lang="en" dir="ltr"', false);
    }
}
