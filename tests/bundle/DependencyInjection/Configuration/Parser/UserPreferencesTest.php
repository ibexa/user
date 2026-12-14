<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\User\DependencyInjection\Configuration\Parser;

use Ibexa\Bundle\Core\DependencyInjection\IbexaCoreExtension;
use Ibexa\Bundle\User\DependencyInjection\Configuration\Parser\UserPreferences;
use Ibexa\Bundle\User\DependencyInjection\IbexaUserExtension;
use Ibexa\Tests\Bundle\Core\DependencyInjection\Configuration\Parser\AbstractParserTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class UserPreferencesTest extends AbstractParserTestCase
{
    private const string SITEACCESS = 'ibexa_demo_site';
    private const string SITEACCESS_GROUP = 'ibexa_demo_group';
    private const string SITEACCESS_PATH = 'ibexa.system.' . self::SITEACCESS . '.user_preferences';

    protected function getContainerExtensions(): array
    {
        return [
            new IbexaCoreExtension([
                new UserPreferences(),
            ]),
            new IbexaUserExtension(),
        ];
    }

    /**
     * @param array<string> $groupValue
     */
    #[DataProvider('provideList')]
    public function testListNotSetInScopeKeepsInheritedValue(
        string $key,
        array $groupValue
    ): void {
        $this->load([
            'system' => [
                self::SITEACCESS_GROUP => [
                    'user_preferences' => [
                        $key => $groupValue,
                    ],
                ],
                self::SITEACCESS => [
                    'user_preferences' => [
                        'short_datetime_format' => ['date_format' => 'dd/MM/yyyy', 'time_format' => 'HH:mm'],
                        'full_datetime_format' => ['date_format' => 'dd/MM/yyyy', 'time_format' => 'HH:mm'],
                    ],
                ],
            ],
        ]);

        $this->assertConfigResolverParameterValue("user_preferences.$key", $groupValue, self::SITEACCESS);
    }

    /**
     * @param array<string> $groupValue
     */
    #[DataProvider('provideList')]
    public function testEmptyListIsRejected(
        string $key,
        array $groupValue
    ): void {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(sprintf(
            'The path "%s.%s" should have at least 1 element(s) defined.',
            self::SITEACCESS_PATH,
            $key
        ));

        $this->load([
            'system' => [
                self::SITEACCESS_GROUP => [
                    'user_preferences' => [
                        $key => $groupValue,
                    ],
                ],
                self::SITEACCESS => [
                    'user_preferences' => [
                        $key => [],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @param array<string, string|null> $format
     */
    #[DataProvider('provideIncompleteDateTimeFormat')]
    public function testIncompleteDateTimeFormatIsRejected(
        string $key,
        array $format,
        string $expectedMessage
    ): void {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(sprintf($expectedMessage, self::SITEACCESS_PATH . '.' . $key));

        $this->loadSiteAccessUserPreferences([$key => $format]);
    }

    public function testListSetInScopeOverridesInheritedValue(): void
    {
        $formats = ['dd mm yyyy' => 'dd LLLL yyyy'];

        $this->load([
            'system' => [
                self::SITEACCESS_GROUP => [
                    'user_preferences' => [
                        'allowed_full_date_formats' => ['mm dd yyyy' => 'LLLL dd, yyyy'],
                    ],
                ],
                self::SITEACCESS => [
                    'user_preferences' => [
                        'allowed_full_date_formats' => $formats,
                    ],
                ],
            ],
        ]);

        $this->assertConfigResolverParameterValue('user_preferences.allowed_full_date_formats', $formats, self::SITEACCESS);
    }

    public function testEmptyAdditionalTranslationsAreDropped(): void
    {
        $this->loadSiteAccessUserPreferences(['additional_translations' => ['de_DE', '', null]]);

        $this->assertConfigResolverParameterValue('user_preferences.additional_translations', ['de_DE'], self::SITEACCESS);
    }

    public function testNonCanonicalAdditionalTranslationIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(sprintf(
            'Invalid configuration for path "%s.additional_translations": Locales in "user_preferences.additional_translations" must use the canonical form, for example "en_US" instead of "en-US". Got ["de_DE","en-US"].',
            self::SITEACCESS_PATH
        ));

        $this->loadSiteAccessUserPreferences(['additional_translations' => ['de_DE', 'en-US']]);
    }

    /**
     * @return iterable<string, array{string, array<string>}>
     */
    public static function provideList(): iterable
    {
        yield 'additional_translations' => ['additional_translations', ['de_DE']];
        yield 'allowed_short_date_formats' => ['allowed_short_date_formats', ['label' => 'yy/MM/dd']];
        yield 'allowed_short_time_formats' => ['allowed_short_time_formats', ['label' => 'HH:mm']];
        yield 'allowed_full_date_formats' => ['allowed_full_date_formats', ['label' => 'dd LLLL yyyy']];
        yield 'allowed_full_time_formats' => ['allowed_full_time_formats', ['label' => 'HH:mm']];
    }

    /**
     * @return iterable<string, array{string, array<string, string|null>, string}>
     */
    public static function provideIncompleteDateTimeFormat(): iterable
    {
        $missingDate = 'The child config "date_format" under "%s" must be configured: The date format';
        $missingTime = 'The child config "time_format" under "%s" must be configured: The time format';
        $nullDate = 'Invalid configuration for path "%s.date_format": The date format cannot be null.';
        $nullTime = 'Invalid configuration for path "%s.time_format": The time format cannot be null.';

        foreach (['full_datetime_format', 'short_datetime_format'] as $key) {
            yield "$key empty" => [$key, [], $missingDate];
            yield "$key without date_format" => [$key, ['time_format' => 'HH:mm'], $missingDate];
            yield "$key without time_format" => [$key, ['date_format' => 'dd/MM/yyyy'], $missingTime];
            yield "$key with null date_format" => [$key, ['date_format' => null, 'time_format' => 'HH:mm'], $nullDate];
            yield "$key with null time_format" => [$key, ['date_format' => 'dd/MM/yyyy', 'time_format' => null], $nullTime];
        }
    }

    /**
     * @param array<string, mixed> $userPreferences
     */
    private function loadSiteAccessUserPreferences(array $userPreferences): void
    {
        $this->load([
            'system' => [
                self::SITEACCESS => [
                    'user_preferences' => $userPreferences,
                ],
            ],
        ]);
    }
}
