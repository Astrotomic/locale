<?php

declare(strict_types=1);

namespace Tests;

use Astrotomic\ISO639\ISO639;
use Astrotomic\Locale\Country;
use Astrotomic\Locale\Language;
use Astrotomic\Locale\Locale;
use Astrotomic\Locale\Providers;
use League\ISO3166\ISO3166;
use League\ISO3166\ISO3166DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;
use UnexpectedValueException;

final class ProvidersTest extends TestCase
{
    protected function tearDown(): void
    {
        Providers::reset();

        parent::tearDown();
    }

    public function test_default_providers_are_reused(): void
    {
        self::assertSame(Providers::defaults(), Providers::defaults());
        self::assertSame(Providers::defaults()->country(), Providers::defaults()->country());
        self::assertSame(Providers::defaults()->language(), Providers::defaults()->language());
    }

    public function test_explicit_and_scoped_providers(): void
    {
        $country = new ISO3166([[
            'alpha2' => 'XX',
            'alpha3' => 'XXX',
            'numeric' => '999',
            'name' => 'Example',
            'currency' => [],
        ]]);
        $language = new ISO639(aliases: ['custom language' => 'de']);
        $scope = new Providers($country, $language);

        self::assertSame('Example', Country::from('XX', $scope)->name);
        self::assertCount(1, Country::all($scope));
        self::assertSame('de', Language::from('custom language', $scope)->alpha2);
        self::assertSame('de-XX', Locale::from('de-XX', $scope)->code());
        self::assertNull(Country::tryFrom('XX'));

        Providers::setCountryProvider($country);
        Providers::setLanguageProvider($language);

        self::assertSame($country, Providers::defaults()->country());
        self::assertSame($language, Providers::defaults()->language());
        self::assertSame('XX', Country::from('Example')->alpha2);

        Providers::reset();

        self::assertNull(Country::tryFrom('XX'));
    }

    public function test_psr11_bindings_and_explicit_priority(): void
    {
        $country = new ISO3166;
        $language = new ISO639(aliases: ['custom language' => 'en']);
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            [ISO3166DataProvider::class, true],
            [ISO639::class, true],
        ]);
        $container->method('get')->willReturnMap([
            [ISO3166DataProvider::class, $country],
            [ISO639::class, $language],
        ]);

        Providers::setContainer($container);

        self::assertSame($country, Providers::defaults()->country());
        self::assertSame($language, Providers::defaults()->language());
        self::assertSame('en', Language::from('custom language')->alpha2);

        $override = new ISO639(aliases: ['custom language' => 'de']);
        Providers::setLanguageProvider($override);
        self::assertSame('de', Language::from('custom language')->alpha2);

        Providers::setLanguageProvider(null);
        self::assertSame('en', Language::from('custom language')->alpha2);
    }

    public function test_concrete_country_binding_and_missing_language_fallback(): void
    {
        $country = new ISO3166;
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => $id === ISO3166::class);
        $container->method('get')->willReturn($country);
        $scope = new Providers(container: $container);

        self::assertSame($country, $scope->country());
        self::assertSame('en', Language::from('en', $scope)->alpha2);
    }

    public function test_invalid_binding_is_not_swallowed(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturn('invalid');

        $this->expectException(UnexpectedValueException::class);

        Country::tryFrom('DE', new Providers(container: $container));
    }

    public function test_container_failure_is_not_swallowed(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willThrowException(new RuntimeException('Container failed'));

        $this->expectExceptionMessage('Container failed');

        Language::tryFrom('de', new Providers(container: $container));
    }
}
