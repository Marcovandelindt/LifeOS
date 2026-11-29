<?php

declare(strict_types=1);

namespace App\Modules\Sandbox\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class SandboxItemData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly ?string $note,
        #[LiteralTypeScriptType('string')]
        public readonly CarbonImmutable $createdAt,
    ) {}
}
