<?php

declare(strict_types=1);

namespace App\Modules\Sandbox\Http\Controllers;

use App\Modules\Sandbox\Actions\CreateSandboxItem;
use App\Modules\Sandbox\Data\SandboxItemData;
use App\Modules\Sandbox\Models\SandboxItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SandboxController
{
    public function index(): Response
    {
        $items = SandboxItem::query()->orderByDesc('created_at')->get();

        return Inertia::render('Sandbox/Index', [
            'items' => SandboxItemData::collect($items),
        ]);
    }

    public function store(Request $request, CreateSandboxItem $action): RedirectResponse
    {
        /** @var array{title: string, note: string|null} $validated */
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        $action->handle($validated['title'], $validated['note'] ?? null);

        return redirect('/sandbox');
    }
}
