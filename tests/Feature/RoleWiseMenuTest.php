<?php

namespace Tests\Feature;

use App\Livewire\AdminMgmt\RoleWiseMenu;
use Tests\TestCase;

class RoleWiseMenuTest extends TestCase
{
    public function test_role_wise_menu_page_requires_authentication(): void
    {
        $response = $this->get('/role-wise-menu');
        $response->assertRedirect('/login');
    }

    public function test_role_wise_menu_component_instantiation(): void
    {
        $component = new RoleWiseMenu();
        $this->assertEquals('role', $component->mode);
        $this->assertEquals('tree', $component->viewMode);
        $this->assertTrue($component->showOnlyActive);

        $component->setMode('user');
        $this->assertEquals('user', $component->mode);

        $component->setMode('role');
        $this->assertEquals('role', $component->mode);
    }
}
