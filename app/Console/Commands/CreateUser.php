<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateUser extends Command
{
    protected $signature = 'user:create {email} {--name=} {--password=} {--admin} {--locale=de}';

    protected $description = 'Create an approved user account';

    /**
     * Creates an approved account with its own calendar.
     * Prints a random password if none was given.
     */
    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));

        if (User::where('email', $email)->exists()) {
            $this->error("A user with the email {$email} already exists.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::password(16, symbols: false);
        $locale = in_array($this->option('locale'), ['de', 'en'], true) ? $this->option('locale') : 'de';

        $user = DB::transaction(function () use ($email, $password, $locale) {
            $user = User::create([
                'name' => $this->option('name') ?: Str::before($email, '@'),
                'email' => $email,
                'password' => $password,
                'locale' => $locale,
            ]);
            $user->forceFill(['approved_at' => now(), 'is_admin' => (bool) $this->option('admin')])->save();
            $user->createPersonalCalendar();

            return $user;
        });

        $this->info("Created {$user->email}".($user->is_admin ? ' (admin)' : '').'.');

        if (! $this->option('password')) {
            $this->line("Password: {$password}");
        }

        return self::SUCCESS;
    }
}
