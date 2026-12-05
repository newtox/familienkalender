<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetStatus;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Support\ResetCookie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetRequestTest extends TestCase
{
    use RefreshDatabase;

    private function request(User $user): string
    {
        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('send')
            ->assertRedirect(route('password.status'));

        return Cookie::queued(ResetCookie::NAME)->getValue();
    }

    private function resetWith(string $cookie)
    {
        return Livewire::withCookie(ResetCookie::NAME, $cookie)
            ->test(ResetStatus::class)
            ->set('password', 'neuesPasswort1')
            ->set('password_confirmation', 'neuesPasswort1')
            ->call('savePassword');
    }

    public function test_full_flow_after_admin_approval(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $cookie = $this->request($user);
        $reset = PasswordResetRequest::first();
        $this->assertNull($reset->approved_at);

        $this->resetWith($cookie)->assertForbidden();

        Livewire::actingAs($admin)->test(Users::class)->call('approveReset', $reset->id);
        auth()->logout();

        $this->resetWith($cookie)->assertRedirect(route('home'));

        $this->assertTrue(Hash::check('neuesPasswort1', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, PasswordResetRequest::count());
    }

    public function test_other_device_cannot_use_approved_request(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->request($user);
        PasswordResetRequest::first()->approve($admin);

        Livewire::withCookie(ResetCookie::NAME, PasswordResetRequest::first()->id.'|wrong-token')
            ->test(ResetStatus::class)
            ->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_approval_expires(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $cookie = $this->request($user);
        PasswordResetRequest::first()->approve($admin);
        $this->travel(25)->hours();

        Livewire::withCookie(ResetCookie::NAME, $cookie)
            ->test(ResetStatus::class)
            ->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_unknown_email_is_rejected(): void
    {
        Livewire::test(ForgotPassword::class)
            ->set('email', 'niemand@example.com')
            ->call('send')
            ->assertHasErrors('email');

        $this->assertSame(0, PasswordResetRequest::count());
    }
}
