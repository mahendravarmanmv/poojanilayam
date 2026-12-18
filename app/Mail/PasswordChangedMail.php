<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Support\Carbon;

/** Security notice after a password reset or a password change in My Account. */
class PasswordChangedMail extends TransactionalMail
{
    /** @param  string  $via  "reset" (forgot password link) or "account" (changed in My Account) */
    public function __construct(public User $user, public string $via = 'account', public ?string $changedAt = null)
    {
        $this->changedAt ??= now()->toIso8601String();
    }

    public function subjectLine(): string
    {
        return 'Your Pooja Go password was changed';
    }

    protected function preheader(): string
    {
        return 'If this was not you, reset your password straight away.';
    }

    protected function template(): string
    {
        return 'emails.auth.password-changed';
    }

    protected function templateData(): array
    {
        return [
            'name' => self::firstName($this->user->name),
            'via' => $this->via === 'reset' ? 'using a password reset link' : 'from your account settings',
            'when' => self::istTimestamp(Carbon::parse($this->changedAt)),
            'email' => $this->user->email,
        ];
    }
}
