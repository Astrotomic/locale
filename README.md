# Locale

[![CI](https://github.com/Astrotomic/locale/actions/workflows/ci.yml/badge.svg)](https://github.com/Astrotomic/locale/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/astrotomic/locale.svg)](https://packagist.org/packages/astrotomic/locale)
[![MIT License](https://img.shields.io/github/license/Astrotomic/locale.svg)](LICENSE)

Framework-independent, extensible ISO country, language and locale value objects for PHP. The underlying data is provided by [league/iso3166](https://packagist.org/packages/league/iso3166) and [astrotomic/iso639](https://packagist.org/packages/astrotomic/iso639).

## Installation

Requires PHP 8.3 or later, intl and mbstring.

```sh
composer require astrotomic/locale
```

## Usage

```php
use Astrotomic\Locale\Country;
use Astrotomic\Locale\Language;
use Astrotomic\Locale\Locale;

$country = Country::from('DEU');
$country->alpha2; // DE
$country->alpha3; // DEU
$country->numeric; // 276
$country->name; // Germany
$country->currencies; // ['EUR']
$country->flag(); // 🇩🇪
$country->displayName('de'); // Deutschland

$language = Language::from('Deutsch');
$language->alpha2; // de
$language->alpha3T; // deu
$language->alpha3B; // ger
$language->name; // German

$locale = new Locale($language, $country);
$locale->code(); // de-DE
Locale::from('de_DE')->equals($locale); // true

(string) $locale; // de-DE
json_encode($locale); // "de-DE"

Country::tryFrom('invalid'); // null
Country::all(); // list<Country>
Language::all(); // list<Language>
```

Country lookup accepts alpha-2, alpha-3, three-digit numeric codes and exact English dataset names. Language lookup accepts alpha-2, bibliographic and terminological alpha-3 codes, names and aliases supported by ISO639. Localized display names use ICU. Locale supports the ISO 639-1 language plus optional ISO 3166-1 alpha-2 country subset, not arbitrary BCP 47 tags (scripts, variants and extensions are intentionally rejected).

All values are readonly and non-final. Equality compares canonical codes, not object identity. String and JSON serialization return canonical codes. Invalid input throws InvalidValue or UnknownValue; tryFrom returns null for either, but does not suppress provider failures.

## Custom providers

Defaults are lazy and reused. Applications can supply the actual ISO provider instances directly:

```php
use Astrotomic\ISO639\ISO639;
use Astrotomic\Locale\Providers;
use League\ISO3166\ISO3166;

Providers::setCountryProvider(new ISO3166);
Providers::setLanguageProvider(new ISO639(aliases: ['my language' => 'de']));
```

For framework integration, pass a PSR-11 container:

```php
Providers::setContainer($container);
```

The resolution order is explicit provider, container binding, then default instance. The container keys are League\ISO3166\ISO3166DataProvider (preferred), League\ISO3166\ISO3166 and Astrotomic\ISO639\ISO639. Invalid bindings and container exceptions are propagated. Container resolution follows the container's own lifetime rules. A custom country provider that supports enumeration can implement Astrotomic\Locale\Contracts\EnumerableCountryProvider; otherwise Country::all throws a LogicException.

For workers or tests, use a separate provider scope instead of mutating the shared configuration:

```php
$scope = new Providers(languageProvider: new ISO639(aliases: ['example' => 'en']));
Language::from('example', $scope);
Locale::from('en-GB', $scope);

Providers::reset(); // clears the shared configuration and cached defaults
```

## Extending values

Factories use late static binding. Domain-specific behavior belongs in subclasses rather than the shared package.

```php
use Astrotomic\Locale\Country;
use Astrotomic\Locale\Exceptions\UnknownValue;
use Astrotomic\Locale\Providers;

readonly class ApiCountry extends Country
{
    public static function from(string $value, ?Providers $providers = null): static
    {
        try {
            return parent::from($value, $providers);
        } catch (UnknownValue $exception) {
            if (strtoupper(trim($value)) !== 'XX') {
                throw $exception;
            }

            return new static('XX', null, null, null, []);
        }
    }
}

ApiCountry::from('XX'); // ApiCountry
ApiCountry::tryFrom('DE'); // ApiCountry
```

Subclasses of Locale can override its protected languageClass and countryClass methods to select their own value object subclasses during parsing. The base classes do not automatically accept unknown ISO codes.

## Development

```sh
composer install
composer check
```

CI tests lowest and stable dependencies on PHP 8.3–8.6 and runs PHPStan at level 10, Rector in dry-run mode, Pint, dependency review and a Git archive content check. Development files are excluded from Git exports.

## License

MIT. See [LICENSE](LICENSE).
