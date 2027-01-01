<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Astrotomic\Locale\Country;
use Astrotomic\Locale\Exceptions\UnknownValue;
use Astrotomic\Locale\Providers;

readonly class CustomCountry extends Country
{
    public static function from(string $value, ?Providers $providers = null): static
    {
        try {
            return parent::from($value, $providers);
        } catch (UnknownValue $exception) {
            if (strtoupper($value) !== 'XX') {
                throw $exception;
            }

            return new static('XX', null, null, null, []);
        }
    }
}
