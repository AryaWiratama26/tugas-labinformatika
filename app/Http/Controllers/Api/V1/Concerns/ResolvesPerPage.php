<?php

namespace App\Http\Controllers\Api\V1\Concerns;

trait ResolvesPerPage
{
    protected function perPage(): int
    {
        return min(max(request()->integer('per_page', 20), 1), 100);
    }
}
