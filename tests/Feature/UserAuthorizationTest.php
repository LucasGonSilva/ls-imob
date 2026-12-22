<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_other_users_but_not_delete_themself(): void
    {
        $admin = User::factory()->admin()->create();
        $broker = User::factory()->create();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('update', $broker));
        $this->assertTrue($admin->can('delete', $broker));
        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_broker_cannot_manage_users(): void
    {
        $broker = User::factory()->create();
        $other = User::factory()->create();

        $this->assertFalse($broker->can('viewAny', User::class));
        $this->assertFalse($broker->can('create', User::class));
        $this->assertFalse($broker->can('update', $other));
        $this->assertFalse($broker->can('delete', $other));
    }

    public function test_broker_can_open_the_panel(): void
    {
        $broker = User::factory()->create();

        $this->actingAs($broker)
            ->get('/painel')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('auth.user.role', 'corretor'));
    }
}
