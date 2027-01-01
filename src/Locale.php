<?php

declare(strict_types=1);

namespace Astrotomic\Locale;

use Astrotomic\Locale\Exceptions\InvalidValue;
use Astrotomic\Locale\Exceptions\UnknownValue;
use JsonSerializable;
use Locale as IntlLocale;
use Stringable;

/**
 * @phpstan-consistent-constructor
 */
readonly class Locale implements JsonSerializable, Stringable
{
    public function __construct(public Language $language, public ?Country $country = null) {}

    public static function from(string $value, ?Providers $providers = null): static
    {
        if (preg_match('/^([a-zA-Z]{2})(?:[-_]([a-zA-Z]{2}))?$/D', trim($value), $matches) !== 1) {
            throw new InvalidValue('Expected a language or language-country locale.');
        }

        return new static(
            static::languageClass()::from($matches[1], $providers),
            isset($matches[2]) ? static::countryClass()::from($matches[2], $providers) : null,
        );
    }

    public static function tryFrom(?string $value, ?Providers $providers = null): ?static
    {
        if ($value === null) {
            return null;
        }

        try {
            return static::from($value, $providers);
        } catch (InvalidValue|UnknownValue) {
            return null;
        }
    }

    /**
     * @return class-string<Language>
     */
    protected static function languageClass(): string
    {
        return Language::class;
    }

    /**
     * @return class-string<Country>
     */
    protected static function countryClass(): string
    {
        return Country::class;
    }

    public function code(): string
    {
        return $this->language->alpha2.($this->country === null ? '' : '-'.$this->country->alpha2);
    }

    public function displayName(Locale|string $locale): string
    {
        return IntlLocale::getDisplayName($this->code(), (string) $locale) ?: $this->code();
    }

    public function equals(self $other): bool
    {
        return $this->code() === $other->code();
    }

    public function __toString(): string
    {
        return $this->code();
    }

    public function jsonSerialize(): string
    {
        return $this->code();
    }
}
