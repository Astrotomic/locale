<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Astrotomic\Locale\Locale;

readonly class CustomLocale extends Locale
{
    protected static function languageClass(): string
    {
        return CustomLanguage::class;
    }

    protected static function countryClass(): string
    {
        return CustomCountry::class;
    }
}
