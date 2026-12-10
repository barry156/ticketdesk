<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TicketEventType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data: the IT helpdesk of a fictional company with realistic tickets.
 * All demo accounts use the password "password".
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $categories = collect(['Hardware', 'Software', 'Netzwerk & VPN', 'Zugänge & Konten', 'Drucker', 'Rechnungen'])
            ->mapWithKeys(fn (string $name) => [$name => Category::create(['name' => $name, 'slug' => Str::slug($name)])]);

        $password = Hash::make('password');
        $make = fn (string $name, string $email, Role $role) => User::factory()->create([
            'name' => $name, 'email' => $email, 'password' => $password, 'role' => $role,
        ]);

        $make('Sabine Admin', 'admin@ticketdesk.test', Role::Admin);
        $agents = [
            $make('Anna Becker', 'agent@ticketdesk.test', Role::Agent),
            $make('Lukas Wagner', 'lukas@ticketdesk.test', Role::Agent),
        ];
        $customers = [
            $make('Max Mustermann', 'kunde@ticketdesk.test', Role::Customer),
            $make('Julia Schneider', 'julia@ticketdesk.test', Role::Customer),
            $make('Tobias Fischer', 'tobias@ticketdesk.test', Role::Customer),
            $make('Elena Weber', 'elena@ticketdesk.test', Role::Customer),
        ];

        $samples = [
            ['VPN-Verbindung bricht nach wenigen Minuten ab', 'Netzwerk & VPN', TicketPriority::High, 'Seit dem Update gestern trennt sich die VPN-Verbindung im Homeoffice nach ca. 5 Minuten. Neu verbinden hilft nur kurz.'],
            ['Neuer Laptop für Mitarbeiterin im Vertrieb', 'Hardware', TicketPriority::Normal, 'Frau Klein beginnt am 1. des Monats. Bitte Laptop mit Standard-Software und Zugang zum CRM vorbereiten.'],
            ['Passwort für das CRM zurücksetzen', 'Zugänge & Konten', TicketPriority::Normal, 'Ich habe mich zu oft vertippt, mein Konto ist gesperrt.'],
            ['Drucker im 2. OG druckt nur leere Seiten', 'Drucker', TicketPriority::Low, 'Der Drucker im Flur zieht das Papier ein, aber die Seiten bleiben leer. Toner wurde letzte Woche getauscht.'],
            ['Excel stürzt beim Öffnen großer Dateien ab', 'Software', TicketPriority::Normal, 'Bei Dateien über 20 MB friert Excel ein und schließt sich. Betroffen ist die Umsatzplanung.'],
            ['Online-Shop nicht erreichbar', 'Netzwerk & VPN', TicketPriority::Urgent, 'Kunden melden, dass der Shop eine Fehlerseite zeigt. Bestellungen gehen gerade nicht ein!'],
            ['Rechnung doppelt abgebucht', 'Rechnungen', TicketPriority::High, 'Die Rechnung RE-2026-1189 wurde zweimal von unserem Konto abgebucht.'],
            ['Zugriff auf Projektordner „Marketing 2027“', 'Zugänge & Konten', TicketPriority::Low, 'Bitte Lesezugriff für das gesamte Marketing-Team einrichten.'],
            ['Monitor flackert', 'Hardware', TicketPriority::Low, 'Der zweite Monitor flackert seit heute Morgen. Kabel habe ich schon getauscht.'],
            ['Outlook synchronisiert keine Termine', 'Software', TicketPriority::Normal, 'Termine aus dem Teamkalender erscheinen nicht mehr auf dem Smartphone.'],
            ['WLAN im Besprechungsraum sehr langsam', 'Netzwerk & VPN', TicketPriority::Normal, 'In Raum 3.12 sind Videocalls kaum möglich, Download unter 2 Mbit/s.'],
            ['Lizenz für Bildbearbeitung abgelaufen', 'Software', TicketPriority::High, 'Die Lizenz ist seit heute abgelaufen, das Design-Team kann nicht weiterarbeiten.'],
            ['Neue Rechnungsadresse hinterlegen', 'Rechnungen', TicketPriority::Low, 'Ab nächstem Monat bitte an unsere neue Adresse in Saarbrücken fakturieren.'],
            ['Tastatur defekt – mehrere Tasten reagieren nicht', 'Hardware', TicketPriority::Low, 'Die Tasten E, R und T funktionieren nur noch sporadisch.'],
            ['Zwei-Faktor-Code kommt nicht an', 'Zugänge & Konten', TicketPriority::High, 'Beim Login ins Kundenportal kommt keine SMS mit dem Code mehr.'],
            ['Scanner speichert nicht mehr im Netzwerkordner', 'Drucker', TicketPriority::Normal, 'Scan-to-Folder meldet „Zugriff verweigert“.'],
        ];

        $replies = [
            'Danke für die Meldung, ich schaue mir das gleich an.',
            'Seit wann besteht das Problem, und sind Kolleginnen oder Kollegen auch betroffen?',
            'Wir haben die Ursache gefunden und behoben. Bitte prüfen Sie, ob alles wieder funktioniert.',
            'Ich habe das Problem an den Dienstleister weitergegeben und melde mich, sobald es Neuigkeiten gibt.',
        ];
        $customerReplies = ['Danke, jetzt funktioniert es wieder!', 'Seit gestern Nachmittag, zwei Kollegen sind auch betroffen.', 'Gibt es schon einen Zwischenstand?'];
        $notes = ['Vermutlich Treiberproblem nach dem letzten Update.', 'Mit Dienstleister telefoniert, dort Ticket #88213.', 'Betrifft wahrscheinlich mehrere Standorte – beobachten.'];

        $statusCycle = [TicketStatus::Open, TicketStatus::InProgress, TicketStatus::Waiting, TicketStatus::InProgress, TicketStatus::Resolved, TicketStatus::Open, TicketStatus::Closed];

        foreach ($samples as $i => [$subject, $category, $priority, $description]) {
            $status = $statusCycle[$i % count($statusCycle)];
            // Deterministic ages: every fourth active ticket is past its deadline.
            $slaMinutes = $priority->slaHours() * 60;
            $ageMinutes = match (true) {
                ! $status->isActive() => 60 * 24 * (1 + $i % 8),
                $i % 4 === 0 => (int) ($slaMinutes * 1.3),
                default => (int) ($slaMinutes * (0.1 + ($i % 5) * 0.15)),
            };
            $createdAt = CarbonImmutable::now()->subMinutes(max(25, $ageMinutes));
            $requester = $customers[$i % count($customers)];
            $assignee = $status === TicketStatus::Open && $i % 2 === 0 ? null : $agents[$i % 2];

            $ticket = new Ticket(['subject' => $subject, 'description' => $description, 'priority' => $priority, 'category_id' => $categories[$category]->id]);
            $ticket->forceFill([
                'status' => $status,
                'requester_id' => $requester->id,
                'assignee_id' => $assignee?->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'resolved_at' => $status->isActive() ? null : $createdAt->addHours(fake()->numberBetween(2, 30)),
            ]);
            $ticket->applySla();
            $ticket->save();

            $ticket->events()->create(['user_id' => $requester->id, 'type' => TicketEventType::Created, 'to' => 'open', 'created_at' => $createdAt]);
            if ($assignee) {
                $ticket->events()->create(['user_id' => $agents[0]->id, 'type' => TicketEventType::Assigned, 'to' => $assignee->name, 'created_at' => $createdAt->addMinutes(20)]);
            }

            // Open tickets have no answer yet; all others have an assignee.
            if ($status !== TicketStatus::Open) {
                $time = $createdAt->addMinutes(fake()->numberBetween(20, 240));
                $this->message($ticket, $assignee, $replies[$i % count($replies)], false, $time);
                $ticket->forceFill(['first_responded_at' => $time])->save();

                if ($i % 3 === 0) {
                    $this->message($ticket, $assignee, $notes[$i % count($notes)], true, $time->addMinutes(5));
                }
                if ($i % 2 === 1) {
                    $this->message($ticket, $requester, $customerReplies[$i % count($customerReplies)], false, $time->addMinutes(90));
                }
                if ($status !== TicketStatus::InProgress) {
                    $ticket->events()->create(['user_id' => $assignee->id, 'type' => TicketEventType::StatusChanged, 'from' => 'in_progress', 'to' => $status->value, 'created_at' => $time->addHours(2)]);
                }
            }
        }
    }

    private function message(Ticket $ticket, User $author, string $body, bool $internal, CarbonImmutable $at): void
    {
        $message = new TicketMessage(['body' => $body, 'internal' => $internal]);
        $message->forceFill(['user_id' => $author->id, 'created_at' => $at, 'updated_at' => $at]);
        $ticket->messages()->save($message);
    }
}
