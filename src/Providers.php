<?php

declare(strict_types=1);

namespace Astrotomic\Locale;

use Astrotomic\ISO639\ISO639;
use League\ISO3166\ISO3166;
use League\ISO3166\ISO3166DataProvider;
use Psr\Container\ContainerInterface;
use UnexpectedValueException;

final class Providers
{
    private static ?self $default = null;

    private ?ISO3166DataProvider $defaultCountry = null;

    private ?ISO639 $defaultLanguage = null;

    public function __construct(
        private ?ISO3166DataProvider $countryProvider = null,
        private ?ISO639 $languageProvider = null,
        private ?ContainerInterface $container = null,
    ) {}

    public static function defaults(): self
    {
        return self::$default ??= new self;
    }

    public static function setCountryProvider(?ISO3166DataProvider $provider): void
    {
        self::defaults()->countryProvider = $provider;
    }

    public static function setLanguageProvider(?ISO639 $provider): void
    {
        self::defaults()->languageProvider = $provider;
    }

    public static function setContainer(?ContainerInterface $container): void
    {
        self::defaults()->container = $container;
    }

    public static function reset(): void
    {
        self::$default = null;
    }

    public function country(): ISO3166DataProvider
    {
        if ($this->countryProvider !== null) {
            return $this->countryProvider;
        }

        foreach ([ISO3166DataProvider::class, ISO3166::class] as $id) {
            if ($this->container?->has($id)) {
                $provider = $this->container->get($id);

                if (! $provider instanceof ISO3166DataProvider) {
                    throw new UnexpectedValueException($id.' must resolve to an ISO3166DataProvider.');
                }

                return $provider;
            }
        }

        return $this->defaultCountry ??= new ISO3166;
    }

    public function language(): ISO639
    {
        if ($this->languageProvider !== null) {
            return $this->languageProvider;
        }

        if ($this->container?->has(ISO639::class)) {
            $provider = $this->container->get(ISO639::class);

            if (! $provider instanceof ISO639) {
                throw new UnexpectedValueException('ISO639 binding must resolve to an ISO639 instance.');
            }

            return $provider;
        }

        return $this->defaultLanguage ??= new ISO639;
    }
}
