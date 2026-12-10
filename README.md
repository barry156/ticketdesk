# Ticketdesk

Helpdesk-Anwendung für IT-Support mit **Laravel 13**, **Vue 3** (TypeScript) und **Inertia**.
Kunden melden Probleme, das Support-Team priorisiert, weist zu und antwortet – mit SLA-Fristen,
Änderungsverlauf, internen Notizen, Dateianhängen, E-Mail-Benachrichtigungen und einer REST-API.

![Dashboard für das Support-Team](docs/dashboard.jpg)

| Ticketliste mit Filtern          | Ticketdetail mit Verlauf         |
| -------------------------------- | -------------------------------- |
| ![Ticketliste](docs/tickets.jpg) | ![Ticketdetail](docs/ticket.jpg) |

## Funktionen

- **Rollen:** Kunde, Agent, Admin. Kunden sehen nur ihre eigenen Tickets; Agenten bearbeiten alle;
  Admins vergeben zusätzlich Rollen. Die Rolle ist nicht per Formular setzbar (Mass Assignment geschützt).
- **Tickets** mit Kategorie, Priorität und Status (Offen → In Bearbeitung → Wartet auf Kunde → Gelöst → Geschlossen).
- **SLA-Fristen** je Priorität (Dringend 4 h, Hoch 8 h, Normal 24 h, Niedrig 72 h). Überfällige Tickets werden
  hervorgehoben; eine Prioritätsänderung berechnet die Frist neu.
- **Antworten und interne Notizen:** Notizen sind nur für das Team sichtbar, auch ihre Anhänge.
  Antwortet ein Kunde auf ein Ticket „Wartet auf Kunde“ oder „Gelöst“, wird es automatisch wieder geöffnet.
- **Änderungsverlauf** (Audit-Trail) für Status, Priorität und Zuweisung.
- **Anhänge:** bis zu 5 Dateien à 5 MB, privat gespeichert, Download nur nach Policy-Prüfung und immer als
  `attachment` mit `nosniff`.
- **Benachrichtigungen** per E-Mail (Queue, `afterCommit`) bei neuem Ticket, Antwort, Statuswechsel und Zuweisung.
- **Dashboard:** aktive, nicht zugewiesene und überfällige Tickets, Ø Zeit bis zur ersten Antwort,
  Verteilung nach Status und Kategorie.
- **Filter, Suche und Pagination** (Suche auch nach Ticketnummer `T-0042`; LIKE-Platzhalter werden escaped).
- **REST-API** mit Sanctum-Tokens und Berechtigungen (`tickets:read`, `tickets:write`), Rate-Limit 60/min.
  Tokens werden in den Einstellungen erstellt und widerrufen.
- Anmeldung mit Zwei-Faktor-Authentifizierung und Passkeys (Laravel Fortify), Hell-/Dunkelmodus,
  barrierearme Formulare und Tabellen, deutsche Oberfläche.

## Technik

| Bereich  | Eingesetzt                                                                                                  |
| -------- | ----------------------------------------------------------------------------------------------------------- |
| Backend  | PHP 8.3, Laravel 13, Fortify, Sanctum, Queues, Notifications, Policies, Form Requests, API Resources        |
| Frontend | Vue 3 (`<script setup>`, TypeScript), Inertia v3, Tailwind CSS 4, shadcn-vue, Wayfinder (typisierte Routen) |
| Qualität | Pest (94 Tests), PHPStan/Larastan Level 7, Pint, ESLint/Prettier über Vite+, `vue-tsc`                      |
| CI       | GitHub Actions: Lint, statische Analyse, Typprüfung, Tests (SQLite und PostgreSQL), Build                   |

Aufbau:

```
app/
  Actions/Tickets/     Geschäftslogik (CreateTicket, UpdateTicket, ReplyToTicket, StoreAttachments)
  Enums/               Role, TicketStatus, TicketPriority (mit SLA-Stunden), TicketEventType
  Http/Controllers/    Web (Inertia) und Api/ (JSON) – beide nutzen dieselben Actions und Policies
  Notifications/       E-Mails über die Queue
  Policies/            TicketPolicy: wer darf sehen, antworten, intern notieren, ändern, herunterladen
resources/js/pages/    Dashboard, tickets/Index|Create|Show, admin/Users, settings/ApiTokens
tests/Feature/         Zugriff, Workflow, Filter, Anhänge, API, Benutzerverwaltung
```

## Lokal starten

Voraussetzungen: PHP 8.3+, Composer, Node.js 22+.

```bash
composer setup                       # Abhängigkeiten, .env, Schlüssel, Migration, Build
php artisan migrate:fresh --seed     # Demodaten
composer dev                         # Server, Queue-Worker, Logs und Vite
```

Demo-Zugänge (Passwort jeweils `password`):

| Rolle | E-Mail                |
| ----- | --------------------- |
| Admin | admin@ticketdesk.test |
| Agent | agent@ticketdesk.test |
| Kunde | kunde@ticketdesk.test |

E-Mails landen lokal im Log (`storage/logs/laravel.log`).

## Öffentliche Demo

Mit `APP_DEMO=true` läuft die Anwendung als öffentliche Demo:

- Die Demo-Konten (`@ticketdesk.test`) sind geschützt: Passwort, E-Mail, 2FA, Passkeys, Löschen
  und ihre Rollen lassen sich nicht ändern (Middleware `ProtectDemoAccounts`), damit niemand andere
  Besucher aussperrt.
- `php artisan demo:reset` setzt Datenbank und Anhänge zurück; der Scheduler führt das jede Nacht um 3 Uhr aus.
- Neue Registrierungen werden automatisch bestätigt, da keine echten E-Mails verschickt werden.
- Ein Hinweisbanner zeigt in der Anwendung, dass es sich um eine Demo handelt.

### Deployment (z. B. Laravel Cloud)

| Einstellung | Wert                                                                                                                  |
| ----------- | --------------------------------------------------------------------------------------------------------------------- |
| Datenbank   | PostgreSQL (die Tests laufen in der CI zusätzlich gegen PostgreSQL)                                                   |
| Build       | `composer install --no-dev --optimize-autoloader` und `npm ci && npm run build`                                       |
| Deploy      | `php artisan migrate --force`, beim ersten Mal zusätzlich `php artisan db:seed --force`                               |
| Scheduler   | aktivieren (für `demo:reset`)                                                                                         |
| Umgebung    | `APP_ENV=production`, `APP_DEBUG=false`, `APP_DEMO=true`, `APP_LOCALE=de`, `MAIL_MAILER=log`, `QUEUE_CONNECTION=sync` |

Bekannte Grenze: Ohne persistenten Speicher (z. B. Object Storage) gehen hochgeladene Anhänge bei einem
Neustart verloren; der Download liefert dann 404. Für die Demo genügt das, da sie ohnehin täglich zurückgesetzt wird.

## API

Token unter _Einstellungen → API-Tokens_ erstellen, dann:

```bash
curl -H "Authorization: Bearer <token>" -H "Accept: application/json" \
     "http://localhost:8000/api/tickets?status=overdue"

curl -X POST -H "Authorization: Bearer <token>" -H "Accept: application/json" \
     -d subject="Healthcheck schlägt fehl" -d description="Seit 5 Minuten keine Antwort vom Shop." \
     -d priority=urgent -d category_id=3 \
     http://localhost:8000/api/tickets
```

| Methode | Pfad                                                            | Berechtigung    |
| ------- | --------------------------------------------------------------- | --------------- |
| GET     | `/api/tickets` (Filter wie in der Oberfläche, `per_page` ≤ 100) | `tickets:read`  |
| GET     | `/api/tickets/{id}`                                             | `tickets:read`  |
| GET     | `/api/tickets/{id}/messages`                                    | `tickets:read`  |
| POST    | `/api/tickets`                                                  | `tickets:write` |
| PATCH   | `/api/tickets/{id}` (Status, Priorität, Bearbeiter – nur Team)  | `tickets:write` |
| POST    | `/api/tickets/{id}/replies`                                     | `tickets:write` |

Die API prüft dieselben Policies wie die Weboberfläche.

## Tests und Prüfungen

```bash
composer ci:check   # Pint, PHPStan, Pest, Lint und Typprüfung des Frontends
php artisan test    # nur die Tests
```
