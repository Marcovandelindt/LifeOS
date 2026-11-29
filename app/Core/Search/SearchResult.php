<?php

declare(strict_types=1);

namespace App\Core\Search;

final readonly class SearchResult
{
    public function __construct(
        public string $module,
        public string $type,
        public string $id,
        public string $title,
        public ?string $subtitle,
        public string $url,
    ) {}
}
