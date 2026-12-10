<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base class: all ticket e-mails are sent through the queue so requests stay fast.
 */
abstract class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Ticket $ticket)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    protected function mail(string $subject): MailMessage
    {
        return (new MailMessage)
            ->subject("[{$this->ticket->number()}] {$subject}")
            ->greeting('Hallo!')
            ->salutation('Ihr Ticketdesk-Team');
    }

    protected function url(): string
    {
        return route('tickets.show', $this->ticket);
    }
}
