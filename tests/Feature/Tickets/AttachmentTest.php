<?php

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
});

test('attachments are stored privately with the ticket', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)->post(route('tickets.store'), [
        'subject' => 'Fehlermeldung beim Login',
        'description' => 'Siehe Screenshot im Anhang.',
        'priority' => 'normal',
        'category_id' => Category::factory()->create()->id,
        'attachments' => [UploadedFile::fake()->image('fehler.png')],
    ])->assertSessionHasNoErrors();

    $attachment = Attachment::sole();
    expect($attachment->original_name)->toBe('fehler.png')
        ->and($attachment->ticket_message_id)->toBeNull();
    Storage::disk('local')->assertExists($attachment->path);
});

test('disallowed file types and oversized files are rejected', function () {
    $this->actingAs(User::factory()->create())->post(route('tickets.store'), [
        'subject' => 'Datei hochladen',
        'description' => 'Bitte prüfen Sie die Dateien.',
        'priority' => 'normal',
        'category_id' => Category::factory()->create()->id,
        'attachments' => [
            UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
            UploadedFile::fake()->create('gross.pdf', 6000, 'application/pdf'),
        ],
    ])->assertSessionHasErrors(['attachments.0', 'attachments.1']);

    expect(Ticket::count())->toBe(0);
});

test('only people who can see the ticket can download its attachments', function () {
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->create();
    Storage::disk('local')->put('tickets/1/log.txt', 'Inhalt');
    $attachment = $ticket->attachments()->create([
        'disk' => 'local', 'path' => 'tickets/1/log.txt', 'original_name' => 'log.txt', 'mime_type' => 'text/plain', 'size' => 6,
    ]);
    $url = route('tickets.attachments.show', [$ticket, $attachment]);

    $this->actingAs($customer)->get($url)->assertOk()->assertDownload('log.txt');
    $this->actingAs(User::factory()->agent()->create())->get($url)->assertOk();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
});

test('attachments of internal notes are hidden from customers', function () {
    $customer = User::factory()->create();
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->create();
    $note = $ticket->messages()->forceCreate(['user_id' => $agent->id, 'body' => 'intern', 'internal' => true]);
    Storage::disk('local')->put('tickets/1/intern.txt', 'x');
    $attachment = Attachment::forceCreate([
        'ticket_id' => $ticket->id, 'ticket_message_id' => $note->id, 'disk' => 'local', 'path' => 'tickets/1/intern.txt', 'original_name' => 'intern.txt', 'mime_type' => 'text/plain', 'size' => 1,
    ]);

    $this->actingAs($customer)->get(route('tickets.attachments.show', [$ticket, $attachment]))->assertForbidden();
    $this->actingAs($agent)->get(route('tickets.attachments.show', [$ticket, $attachment]))->assertOk();
});

test('an attachment cannot be downloaded through another ticket', function () {
    $customer = User::factory()->create();
    $own = Ticket::factory()->for($customer, 'requester')->create();
    $foreign = Ticket::factory()->create();
    Storage::disk('local')->put('tickets/2/geheim.txt', 'x');
    $attachment = $foreign->attachments()->create([
        'disk' => 'local', 'path' => 'tickets/2/geheim.txt', 'original_name' => 'geheim.txt', 'mime_type' => 'text/plain', 'size' => 1,
    ]);

    $this->actingAs($customer)->get(route('tickets.attachments.show', [$own, $attachment]))->assertForbidden();
});

test('a missing file returns 404 instead of an error', function () {
    $customer = User::factory()->create();
    $ticket = Ticket::factory()->for($customer, 'requester')->create();
    $attachment = $ticket->attachments()->create([
        'disk' => 'local', 'path' => 'tickets/1/weg.txt', 'original_name' => 'weg.txt', 'mime_type' => 'text/plain', 'size' => 1,
    ]);

    $this->actingAs($customer)->get(route('tickets.attachments.show', [$ticket, $attachment]))->assertNotFound();
});
