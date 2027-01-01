<?php

declare(strict_types=1);

namespace Tests;

use Astrotomic\Locale\Country;
use Astrotomic\Locale\Exceptions\InvalidValue;
use Astrotomic\Locale\Language;
use Astrotomic\Locale\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\CustomCountry;
use Tests\Fixtures\CustomLanguage;
use Tests\Fixtures\CustomLocale;

final class LocaleTest extends TestCase
{
    #[DataProvider('locales')]
    public function test_parse(string $input, string $expected): void
    {
        self::assertSame($expected, Locale::from($input)->code());
    }

    public static function locales(): iterable
    {
        yield ['de-DE', 'de-DE'];
        yield [' DE_de ', 'de-DE'];
        yield ['en_US', 'en-US'];
        yield ['en', 'en'];
    }

    public function test_composition_and_serialization(): void
    {
        $locale = new Locale(Language::from('en'), Country::from('GB'));

        self::assertSame('en-GB', (string) $locale);
        self::assertSame('"en-GB"', json_encode($locale, JSON_THROW_ON_ERROR));
        self::assertTrue($locale->equals(Locale::from('EN_gb')));
        self::assertFalse($locale->equals(Locale::from('en-US')));
        self::assertFalse($locale->equals(Locale::from('en')));
        self::assertNull(Locale::from('en')->country);
        self::assertNotSame('', $locale->displayName('de'));
    }

    public function test_invalid_locale(): void
    {
        $this->expectException(InvalidValue::class);

        Locale::from('zh-Hant-TW');
    }

    public function test_try_from(): void
    {
        self::assertNull(Locale::tryFrom(null));
        self::assertNull(Locale::tryFrom(''));
        self::assertNull(Locale::tryFrom('xx-DE'));
        self::assertNull(Locale::tryFrom('en-XX'));
    }

    public function test_subclass_composition(): void
    {
        $locale = CustomLocale::from('en-XX');

        self::assertInstanceOf(CustomLocale::class, $locale);
        self::assertInstanceOf(CustomCountry::class, $locale->country);
        self::assertInstanceOf(CustomLanguage::class, $locale->language);
        self::assertSame('en-XX', $locale->code());
        self::assertInstanceOf(CustomLocale::class, CustomLocale::tryFrom('de-DE'));
    }
}
