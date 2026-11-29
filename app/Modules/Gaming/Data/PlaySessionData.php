<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Data;

use App\Modules\Gaming\Enums\Platform;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class PlaySessionData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly Platform $platform,
        public readonly int $durationMinutes,
        #[LiteralTypeScriptType('string')]
        public readonly CarbonImmutable $startedAt,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $endedAt,
    ) {}
}
