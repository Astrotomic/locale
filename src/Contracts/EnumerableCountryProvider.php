<?php

declare(strict_types=1);

namespace Astrotomic\Locale\Contracts;

use League\ISO3166\ISO3166DataProvider;

interface EnumerableCountryProvider extends ISO3166DataProvider
{
    /**
     * @return iterable<array-key, array<string, mixed>>
     */
    public function all(): iterable;
}
