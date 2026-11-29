<?php

declare(strict_types=1);

namespace App\Core\Search;

interface SearchProvider
{
    /**
     * @return list<SearchResult>
     */
    public function search(string $query): array;
}
