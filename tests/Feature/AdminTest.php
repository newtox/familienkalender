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

    public function test_admin_can_edit_another_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['email' => 'oma@example.com']);
        $other = User::factory()->create(['email' => 'papa@example.com']);
        $oldPassword = $user->password;

        Livewire::actingAs($admin)->test(Users::class)
            ->call('edit', $user->id)
            ->assertSet('name', $user->name)
            ->set('name', 'Oma Gisela')
            ->set('email', 'Gisela@Example.com')
            ->set('color', '#DB2777')
            ->set('locale', 'en')
            ->set('isAdmin', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editing', false);

        $user->refresh();
        $this->assertSame('Oma Gisela', $user->name);
        $this->assertSame('gisela@example.com', $user->email);
        $this->assertSame('#db2777', $user->color);
        $this->assertSame('en', $user->locale);
        $this->assertTrue($user->is_admin);
        $this->assertSame($oldPassword, $user->password);

        Livewire::actingAs($admin)->test(Users::class)
            ->call('edit', $user->id)
            ->set('email', 'papa@example.com')
            ->call('save')
            ->assertHasErrors('email');

        Livewire::actingAs($admin)->test(Users::class)
            ->call('edit', $user->id)
            ->set('password', 'neuesPasswort1')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('neuesPasswort1', $user->fresh()->password));
        $this->assertSame('papa@example.com', $other->fresh()->email);
    }

    public function test_admin_cannot_demote_or_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('edit', $admin->id)
            ->set('isAdmin', false)
            ->call('save')
            ->call('delete', $admin->id);

        $this->assertTrue($admin->fresh()->is_admin);
        $this->assertModelExists($admin);
    }

    public function test_component_refuses_non_admins(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Users::class)->assertForbidden();
    }
}
