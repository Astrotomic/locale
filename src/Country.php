<?php

declare(strict_types=1);

namespace Astrotomic\Locale;

use Astrotomic\Locale\Contracts\EnumerableCountryProvider;
use Astrotomic\Locale\Exceptions\InvalidValue;
use Astrotomic\Locale\Exceptions\UnknownValue;
use JsonSerializable;
use League\ISO3166\Exception\DomainException;
use League\ISO3166\Exception\OutOfBoundsException;
use League\ISO3166\ISO3166;
use Locale as IntlLocale;
use LogicException;
use Stringable;
use UnexpectedValueException;

/**
 * @phpstan-consistent-constructor
 */
readonly class Country implements JsonSerializable, Stringable
{
    /**
     * @param  list<string>  $currencies
     */
    protected function __construct(
        public string $alpha2,
        public ?string $name,
        public ?string $alpha3,
        public ?string $numeric,
        public array $currencies,
    ) {}

    public static function from(string $value, ?Providers $providers = null): static
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidValue('Country cannot be empty.');
        }

        $iso = ($providers ?? Providers::defaults())->country();
        $name = $iso instanceof ISO3166 ? $iso->exactName(...) : $iso->name(...);

        foreach ([$iso->alpha2(...), $iso->alpha3(...), $iso->numeric(...), $name] as $lookup) {
            try {
                return static::fromData($lookup($value));
            } catch (DomainException|OutOfBoundsException) {
                continue;
            }
        }

        throw new UnknownValue('Unknown country: '.$value);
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
        $iso = ($providers ?? Providers::defaults())->country();

        if (! $iso instanceof ISO3166 && ! $iso instanceof EnumerableCountryProvider) {
            throw new LogicException('Country enumeration requires an enumerable provider.');
        }

        $countries = [];
        foreach ($iso->all() as $data) {
            $countries[] = static::fromData($data);
        }

        return $countries;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function fromData(array $data): static
    {
        $alpha2 = $data['alpha2'] ?? null;
        $alpha3 = $data['alpha3'] ?? null;
        $numeric = $data['numeric'] ?? null;
        $name = $data['name'] ?? null;
        $currency = $data['currency'] ?? null;

        if (! is_string($alpha2) || ! is_string($alpha3) || ! is_string($numeric) || ! is_string($name) || ! is_array($currency)) {
            throw new UnexpectedValueException('Invalid country provider data.');
        }

        $currencies = [];
        foreach ($currency as $code) {
            if (! is_string($code)) {
                throw new UnexpectedValueException('Invalid country currency.');
            }

            $currencies[] = $code;
        }

        return new static(strtoupper($alpha2), $name, strtoupper($alpha3), $numeric, $currencies);
    }

    public function displayName(Locale|string $locale): string
    {
        return IntlLocale::getDisplayRegion('und-'.$this->alpha2, (string) $locale) ?: ($this->name ?? $this->alpha2);
    }

    public function flag(): string
    {
        if (preg_match('/^[A-Z]{2}$/D', $this->alpha2) !== 1) {
            throw new LogicException('A flag requires an uppercase two-letter country code.');
        }

        return (mb_chr(0x1F1E6 + ord($this->alpha2[0]) - ord('A'), 'UTF-8') ?: '')
            .(mb_chr(0x1F1E6 + ord($this->alpha2[1]) - ord('A'), 'UTF-8') ?: '');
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
