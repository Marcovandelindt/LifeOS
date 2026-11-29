<?php

declare(strict_types=1);

use App\Modules\Sandbox\Models\SandboxItem;

it('creates a sandbox item with title and note', function (): void {
    $response = $this->post('/sandbox', [
        'title' => 'Test item',
        'note' => 'Een notitie',
    ]);

    $response->assertRedirect('/sandbox');
    $this->assertDatabaseHas('sandbox_items', [
        'title' => 'Test item',
        'note' => 'Een notitie',
    ]);
});

it('creates a sandbox item without a note', function (): void {
    $this->post('/sandbox', ['title' => 'Alleen titel'])
        ->assertRedirect('/sandbox');

    expect(SandboxItem::query()->where('title', 'Alleen titel')->first())
        ->not->toBeNull()
        ->note->toBeNull();
});

it('requires a title', function (): void {
    $response = $this->post('/sandbox', ['title' => '']);

    $response->assertSessionHasErrors('title');
});
