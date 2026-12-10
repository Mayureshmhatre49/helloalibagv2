<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMenuLinkTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        return User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)])->id,
            'two_factor_enabled' => false,
        ]);
    }

    public function test_admins_see_the_admin_panel_link(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get('/')
            ->assertOk()
            ->assertSee('Admin panel')
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_other_accounts_and_guests_do_not(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Admin panel')->assertDontSee(route('admin.dashboard'), false);

        foreach (['owner', 'user'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get('/')
                ->assertOk()
                ->assertDontSee('Admin panel')
                ->assertDontSee(route('admin.dashboard'), false);
        }
    }
}
