<?php

namespace Tests\Feature;

use App\Livewire\Settings\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_tabs_render(): void
    {
        $user = User::factory()->create();

        foreach (['account', 'password', 'language', 'appearance'] as $tab) {
            $this->actingAs($user)->get(route('settings', $tab))->assertOk();
        }

        $this->actingAs($user)->get('/settings/unknown')->assertRedirect(route('settings'));
    }

    public function test_name_can_be_changed_without_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'Neuer Name')
            ->call('saveAccount')
            ->assertHasNoErrors();

        $this->assertSame('Neuer Name', $user->fresh()->name);
    }

    public function test_email_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)
            ->set('email', 'neu@example.com')
            ->call('saveAccount')
            ->assertHasErrors('account_password')
            ->set('account_password', 'falsch')
            ->call('saveAccount')
            ->assertHasErrors('account_password')
            ->set('account_password', 'password')
            ->call('saveAccount')
            ->assertHasNoErrors();

        $this->assertSame('neu@example.com', $user->fresh()->email);
    }

    public function test_password_can_be_changed(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'password')
            ->set('password', 'neuesPasswort1')
            ->set('password_confirmation', 'neuesPasswort1')
            ->call('savePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('neuesPasswort1', $user->fresh()->password));
    }

    public function test_language_is_saved_per_user(): void
    {
        $user = User::factory()->create(['locale' => 'de']);

        Livewire::actingAs($user)->test(Index::class)->call('setLocale', 'en');

        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_theme_and_accent_are_saved_and_validated(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)
            ->call('setAppearance', 'dark', 'teal')
            ->assertDispatched('theme-changed', theme: 'dark', accent: 'teal');

        $this->assertSame(['dark', 'teal'], [$user->fresh()->theme, $user->fresh()->accent]);

        Livewire::actingAs($user)->test(Index::class)
            ->call('setAppearance', null, 'gold')
            ->assertHasErrors('accent');
    }

    public function test_user_can_pick_and_clear_a_person_color(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Index::class)
            ->set('personColor', '#EA580C')->assertHasNoErrors()
            ->set('personColor', 'orange')->assertHasErrors('personColor');
        $this->assertSame('#ea580c', $user->fresh()->color);

        Livewire::actingAs($user)->test(Index::class)->set('personColor', null);
        $this->assertNull($user->fresh()->color);
    }
}
