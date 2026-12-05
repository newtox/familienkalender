<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSeeLivewire(Login::class);
    }

    public function test_first_registered_user_becomes_approved_admin(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Justin')
            ->set('email', 'justin@example.com')
            ->set('password', 'geheim1234')
            ->set('password_confirmation', 'geheim1234')
            ->call('register')
            ->assertRedirect(route('home'));

        $user = User::firstWhere('email', 'justin@example.com');
        $this->assertTrue($user->is_admin);
        $this->assertTrue($user->isApproved());
        $this->assertAuthenticatedAs($user);
    }

    public function test_later_registrations_wait_for_approval(): void
    {
        User::factory()->admin()->create();

        Livewire::test(Register::class)
            ->set('name', 'Oma')
            ->set('email', 'oma@example.com')
            ->set('password', 'geheim1234')
            ->set('password_confirmation', 'geheim1234')
            ->call('register')
            ->assertRedirect(route('pending'));

        $this->assertGuest();
        $this->assertFalse(User::firstWhere('email', 'oma@example.com')->isApproved());
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(Register::class)
            ->set('name', '')
            ->set('email', 'taken@example.com')
            ->set('password', 'kurz')
            ->set('password_confirmation', 'anders')
            ->call('register')
            ->assertHasErrors(['name', 'email', 'password']);
    }

    public function test_pending_user_cannot_sign_in(): void
    {
        $user = User::factory()->pending()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('pending'));

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'falsch')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_approved_user_can_sign_in_and_out(): void
    {
        $user = User::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unapproved_session_is_logged_out(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('pending'));
        $this->assertGuest();
    }

    public function test_user_create_command_creates_approved_admin_once(): void
    {
        $this->artisan('user:create', ['email' => 'Admin@Example.com', '--admin' => true, '--password' => 'geheim1234'])
            ->assertSuccessful();

        $user = User::firstWhere('email', 'admin@example.com');
        $this->assertTrue($user->is_admin);
        $this->assertTrue($user->isApproved());

        $this->artisan('user:create', ['email' => 'admin@example.com', '--password' => 'anderes123'])->assertFailed();
    }
}
