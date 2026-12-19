<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_error_code_gets_the_calendar_design(): void
    {
        Route::get('/fails/{code}', fn (int $code) => abort($code));

        $texts = [400 => '4xx', 401 => '4xx', 402 => '4xx', 403 => '403', 404 => '404', 405 => '4xx', 413 => '413', 419 => '419', 422 => '4xx', 429 => '429', 500 => '500', 502 => '500', 503 => '503'];
        foreach (['de', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach ($texts as $code => $key) {
                $this->get('/fails/'.$code)->assertStatus($code)
                    ->assertSee('<title>'.$code.' · '.config('app.name').'</title>', false)
                    ->assertSee(__('errors.'.$key.'_title'), false);
            }
        }
    }

    public function test_unknown_urls_show_the_404_in_the_visitors_language(): void
    {
        $this->withHeader('Accept-Language', 'en-US')->get('/does-not-exist')->assertNotFound()
            ->assertSee(__('errors.404_title', [], 'en'));
    }
}
