<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_open_user_management(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users'))->assertOk();
    }

    public function test_admin_can_approve_and_reject_registrations(): void
    {
        $admin = User::factory()->admin()->create();
        $approve = User::factory()->pending()->create(['name' => 'Oma']);
        $reject = User::factory()->pending()->create(['name' => 'Spam']);

        Livewire::actingAs($admin)->test(Users::class)
            ->assertSee('Oma')
            ->call('approve', $approve->id)
            ->call('delete', $reject->id);

        $this->assertTrue($approve->fresh()->isApproved());
        $this->assertModelMissing($reject);
    }

    public function test_admin_can_toggle_admin_and_set_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('toggleAdmin', $user->id)
            ->call('openPassword', $user->id)
            ->set('password', 'neuesPasswort1')
            ->call('savePassword')
            ->assertHasNoErrors();

        $this->assertTrue($user->fresh()->is_admin);
        $this->assertTrue(Hash::check('neuesPasswort1', $user->fresh()->password));
    }

    public function test_admin_cannot_demote_or_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('toggleAdmin', $admin->id)
            ->call('delete', $admin->id);

        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_component_refuses_non_admins(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Users::class)->assertForbidden();
    }
}
