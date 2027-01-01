<?php

declare(strict_types=1);

namespace Tests;

use Astrotomic\Locale\Exceptions\InvalidValue;
use Astrotomic\Locale\Exceptions\UnknownValue;
use Astrotomic\Locale\Language;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\CustomLanguage;

final class LanguageTest extends TestCase
{
    #[DataProvider('identifiers')]
    public function test_lookup(string $identifier): void
    {
        $language = Language::from($identifier);

        self::assertSame('de', $language->alpha2);
        self::assertSame('deu', $language->alpha3T);
        self::assertSame('ger', $language->alpha3B);
        self::assertSame('German', $language->name);
    }

    public static function identifiers(): iterable
    {
        foreach (['de', 'DE', ' de ', 'deu', 'ger', 'German', 'Deutsch'] as $identifier) {
            yield [$identifier];
        }
    }

    public function test_unknown_language(): void
    {
        $this->expectException(UnknownValue::class);

        Language::from('xx');
    }

    public function test_empty_language(): void
    {
        $this->expectException(InvalidValue::class);

        Language::from('');
    }

    public function test_try_from(): void
    {
        self::assertNull(Language::tryFrom(null));
        self::assertNull(Language::tryFrom(''));
        self::assertNull(Language::tryFrom('xx'));
        self::assertInstanceOf(Language::class, Language::tryFrom('de'));
    }

    public function test_serialization_and_equality(): void
    {
        $language = Language::from('de');

        self::assertSame('de', (string) $language);
        self::assertSame('"de"', json_encode($language, JSON_THROW_ON_ERROR));
        self::assertTrue($language->equals(Language::from('ger')));
        self::assertFalse($language->equals(Language::from('en')));
        self::assertSame('Deutsch', $language->displayName('de'));
    }

    public function test_all(): void
    {
        $languages = Language::all();

        self::assertGreaterThan(150, count($languages));
        self::assertContainsOnlyInstancesOf(Language::class, $languages);
        self::assertCount(count($languages), array_unique(array_map(static fn (Language $language): string => $language->alpha2, $languages)));
    }

    public function test_subclass_factories(): void
    {
        self::assertInstanceOf(CustomLanguage::class, CustomLanguage::from('de'));
        self::assertInstanceOf(CustomLanguage::class, CustomLanguage::tryFrom('en'));
        self::assertContainsOnlyInstancesOf(CustomLanguage::class, CustomLanguage::all());
    }
}
