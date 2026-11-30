<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class UpdateGameData extends Data
{
    public function __construct(
        #[LiteralTypeScriptType('File | null')]
        public readonly ?UploadedFile $coverFile,
        public readonly ?string $imageUrl,
        public readonly ?float $price,
        public readonly ?int $userRating,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'coverFile' => ['nullable', 'file', 'image', 'max:5120'],
            'imageUrl' => ['nullable', 'url', 'max:500'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'userRating' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }
}
