<?php

declare(strict_types=1);

namespace App\Modules\Sandbox\Actions;

use App\Modules\Sandbox\Models\SandboxItem;
use Illuminate\Support\Facades\DB;

final readonly class CreateSandboxItem
{
    public function handle(string $title, ?string $note): SandboxItem
    {
        return DB::transaction(function () use ($title, $note): SandboxItem {
            $item = new SandboxItem;
            $item->title = $title;
            $item->note = $note;
            $item->save();

            return $item;
        });
    }
}
