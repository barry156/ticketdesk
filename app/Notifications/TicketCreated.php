<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class TicketCreated extends TicketNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->mail('Ihre Anfrage ist eingegangen')
            ->line("Wir haben Ihre Anfrage „{$this->ticket->subject}“ erhalten.")
            ->line('Geplante Bearbeitung bis: '.$this->ticket->due_at->timezone('Europe/Berlin')->format('d.m.Y H:i').' Uhr.')
            ->action('Ticket ansehen', $this->url());
    }
}
