<?php

namespace App\Listeners;

use App\Support\EmailText;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Email;

/**
 * Adds a plain-text version to any HTML-only email just before it is sent.
 */
class AddPlainTextPart
{
    public function handle(MessageSending $event): void
    {
        $message = $event->message;

        if (! $message instanceof Email || $message->getTextBody() !== null) {
            return;
        }

        $html = $message->getHtmlBody();
        if (is_string($html) && $html !== '') {
            $message->text(EmailText::fromHtml($html), 'utf-8');
        }
    }
}
