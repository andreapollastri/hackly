<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Create a user, or reset the password (and optionally two-factor authentication) of one.
 * Every user is an administrator of the workspace.
 */
class HacklyUserCommand extends Command
{
    protected $signature = 'hackly:user
        {email : The email address to sign in with}
        {--name= : Display name (new users)}
        {--password= : A password of at least 12 characters (prompted when omitted)}
        {--generate : Generate a random password and print it once}
        {--reset-2fa : Turn off two-factor authentication, for a user who lost their device}';

    protected $description = 'Create a Hackly user, or reset the password of an existing one';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        $generated = (bool) $this->option('generate');
        $password = $generated ? Str::password(20) : ($this->option('password') ?: $this->secret('Password (12+ characters)'));

        if (Validator::make(['password' => $password], ['password' => ['required', 'string', Password::min(12)]])->fails()) {
            $this->error('The password must be at least 12 characters.');

            return self::FAILURE;
        }

        if ($user === null) {
            $name = (string) ($this->option('name') ?: Str::of($email)->before('@')->replace(['.', '_', '-'], ' ')->title());
            $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => $password]);
            $this->info("Created {$user->email}.");
        } else {
            $user->forceFill(['password' => $password])->save();
            $this->info("Password of {$user->email} changed.");
        }

        if ($this->option('reset-2fa')) {
            $user->forceFill([
                'app_authentication_secret' => null,
                'app_authentication_recovery_codes' => null,
                'has_email_authentication' => false,
            ])->save();
            $this->warn('Two-factor authentication turned off. Ask them to turn it on again from their profile.');
        }

        if ($generated) {
            $this->line('Password: <comment>'.$password.'</comment> (shown once)');
        }

        return self::SUCCESS;
    }
}
