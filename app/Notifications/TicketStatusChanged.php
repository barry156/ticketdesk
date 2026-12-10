<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class TicketStatusChanged extends TicketNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->mail('Status geändert: '.$this->ticket->status->label())
            ->line("Der Status Ihres Tickets „{$this->ticket->subject}“ ist jetzt: {$this->ticket->status->label()}.")
            ->action('Ticket ansehen', $this->url());
    }
}
