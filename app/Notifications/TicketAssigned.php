<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class TicketAssigned extends TicketNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->mail('Ihnen zugewiesen')
            ->line("Das Ticket „{$this->ticket->subject}“ ({$this->ticket->priority->label()}) wurde Ihnen zugewiesen.")
            ->line('Fällig bis: '.$this->ticket->due_at->timezone('Europe/Berlin')->format('d.m.Y H:i').' Uhr.')
            ->action('Ticket öffnen', $this->url());
    }
}
