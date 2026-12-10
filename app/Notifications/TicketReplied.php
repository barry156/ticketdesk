<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

class TicketReplied extends TicketNotification
{
    public function __construct(Ticket $ticket, public TicketMessage $message)
    {
        parent::__construct($ticket);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mail('Neue Antwort')
            ->line("{$this->message->author->name} hat auf „{$this->ticket->subject}“ geantwortet:")
            ->line(Str::limit($this->message->body, 400))
            ->action('Antwort lesen', $this->url());
    }
}
