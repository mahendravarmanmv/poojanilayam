<?php

namespace App\Mail;

use App\Models\User;

/** Sent once, when a new customer account is ready (verified sign-up or first Google sign-in). */
class WelcomeMail extends TransactionalMail
{
    public function __construct(public User $user)
    {
    }

    public function subjectLine(): string
    {
        return 'Welcome to Pooja Go, ' . self::firstName($this->user->name);
    }

    protected function preheader(): string
    {
        return 'Your account is ready. Book poojas, find priests and shop puja essentials in one place.';
    }

    protected function template(): string
    {
        return 'emails.auth.welcome';
    }

    protected function templateData(): array
    {
        return ['name' => self::firstName($this->user->name)];
    }
}
