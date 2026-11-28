<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CardUpdate extends Notification
{
    public function __construct(private string $title, private string $message) {}

    public function via(object $recipient): array
    {
        $preferences = $recipient->preferences ?? [];
        $channels = ($preferences['in_app'] ?? true) ? ['database'] : [];
        if (! $recipient->demo_group && $recipient->email_verified_at && ($preferences['email'] ?? false)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $recipient): MailMessage
    {
        return (new MailMessage)->subject($this->title)->line($this->message)->action('Open wallet', url('/wallet'));
    }

    public function toArray(object $recipient): array
    {
        return ['title' => $this->title, 'message' => $this->message];
    }
}
