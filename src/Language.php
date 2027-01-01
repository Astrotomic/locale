<?php

declare(strict_types=1);

namespace Astrotomic\Locale;

use Astrotomic\ISO639\ISO639;
use Astrotomic\Locale\Exceptions\InvalidValue;
use Astrotomic\Locale\Exceptions\UnknownValue;
use JsonSerializable;
use Locale as IntlLocale;
use OutOfBoundsException;
use Stringable;
use UnexpectedValueException;

/**
 * @phpstan-consistent-constructor
 */
readonly class Language implements JsonSerializable, Stringable
{
    protected function __construct(
        public string $alpha2,
        public ?string $name,
        public ?string $alpha3T,
        public ?string $alpha3B,
    ) {}

    public static function from(string $value, ?Providers $providers = null): static
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidValue('Language cannot be empty.');
        }

        $iso = ($providers ?? Providers::defaults())->language();

        try {
            return static::fromData($iso->find($value));
        } catch (OutOfBoundsException $exception) {
            throw new UnknownValue('Unknown language: '.$value, previous: $exception);
        }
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
     * @return list<static>
     */
    public static function all(?Providers $providers = null): array
    {
        $languages = [];
        foreach (($providers ?? Providers::defaults())->language()->all() as $data) {
            if (! is_array($data)) {
                throw new UnexpectedValueException('Invalid language provider data.');
            }

            $languages[] = static::fromData($data);
        }

        return $languages;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    protected static function fromData(array $data): static
    {
        $alpha2 = $data[ISO639::KEY_639_1] ?? null;
        $name = $data[ISO639::KEY_NAME] ?? null;
        $alpha3T = $data[ISO639::KEY_639_2T] ?? null;
        $alpha3B = $data[ISO639::KEY_639_2B] ?? null;

        if (! is_string($alpha2) || ! is_string($name) || ! is_string($alpha3T) || ! is_string($alpha3B)) {
            throw new UnexpectedValueException('Invalid language provider data.');
        }

        return new static(strtolower($alpha2), $name, strtolower($alpha3T), strtolower($alpha3B));
    }

    public function displayName(Locale|string $locale): string
    {
        return IntlLocale::getDisplayLanguage($this->alpha2, (string) $locale) ?: ($this->name ?? $this->alpha2);
    }

    public function equals(self $other): bool
    {
        return $this->alpha2 === $other->alpha2;
    }

    public function __toString(): string
    {
        return $this->alpha2;
    }

    public function jsonSerialize(): string
    {
        return $this->alpha2;
    }
}
