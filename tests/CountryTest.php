<?php

declare(strict_types=1);

namespace Tests;

use Astrotomic\Locale\Country;
use Astrotomic\Locale\Exceptions\InvalidValue;
use Astrotomic\Locale\Exceptions\UnknownValue;
use Astrotomic\Locale\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\CustomCountry;

final class CountryTest extends TestCase
{
    #[DataProvider('identifiers')]
    public function test_lookup(string $identifier): void
    {
        $country = Country::from($identifier);

        self::assertSame('DE', $country->alpha2);
        self::assertSame('DEU', $country->alpha3);
        self::assertSame('276', $country->numeric);
        self::assertSame('Germany', $country->name);
        self::assertContains('EUR', $country->currencies);
    }

    public static function identifiers(): iterable
    {
        foreach (['DE', 'de', ' DE ', 'DEU', '276', 'Germany'] as $identifier) {
            yield [$identifier];
        }
    }

    public function test_unknown_country(): void
    {
        $this->expectException(UnknownValue::class);

        Country::from('XX');
    }

    public function test_empty_country(): void
    {
        $this->expectException(InvalidValue::class);

        Country::from(' ');
    }

    public function test_try_from(): void
    {
        self::assertNull(Country::tryFrom(null));
        self::assertNull(Country::tryFrom(''));
        self::assertNull(Country::tryFrom('not a country'));
        self::assertInstanceOf(Country::class, Country::tryFrom('DE'));
    }

    public function test_serialization_and_equality(): void
    {
        $country = Country::from('DE');

        self::assertSame('DE', (string) $country);
        self::assertSame('"DE"', json_encode($country, JSON_THROW_ON_ERROR));
        self::assertTrue($country->equals(Country::from('DEU')));
        self::assertFalse($country->equals(Country::from('US')));
        self::assertSame('🇩🇪', $country->flag());
        self::assertSame('Deutschland', $country->displayName(Locale::from('de-DE')));
    }

    public function test_all(): void
    {
        $countries = Country::all();

        self::assertGreaterThan(200, count($countries));
        self::assertContainsOnlyInstancesOf(Country::class, $countries);
        self::assertCount(count($countries), array_unique(array_map(static fn (Country $country): string => $country->alpha2, $countries)));
    }

    public function test_subclasses_can_extend_lookup(): void
    {
        self::assertInstanceOf(CustomCountry::class, CustomCountry::from('DE'));
        self::assertInstanceOf(CustomCountry::class, CustomCountry::tryFrom('XX'));
        self::assertSame('XX', CustomCountry::from('XX')->alpha2);
        self::assertNull(CustomCountry::from('XX')->name);
        self::assertContainsOnlyInstancesOf(CustomCountry::class, CustomCountry::all());
        self::assertNull(Country::tryFrom('XX'));
    }
}
