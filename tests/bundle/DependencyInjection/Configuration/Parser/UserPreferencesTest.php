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

final class UserPreferencesTest extends AbstractParserTestCase
{
    private const string SITEACCESS = 'ibexa_demo_site';
    private const string SITEACCESS_GROUP = 'ibexa_demo_group';
    private const string DEPRECATION_PREFIX = 'Since ibexa/user 5.0.12: ';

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
     * @dataProvider provideList
     *
     * @param array<string> $groupValue
     */
    public function testListNotSetInScopeKeepsInheritedValue(
        string $key,
        array $groupValue
    ): void {
        $deprecations = $this->loadCollectingDeprecations([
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
        self::assertSame([], $deprecations);
    }

    /**
     * @dataProvider provideList
     * @dataProvider provideDateTimeFormat
     *
     * @param array<string> $groupValue
     */
    public function testEmptyValueInScopeIsDeprecatedAndKeepsInheritedValue(
        string $key,
        array $groupValue
    ): void {
        $deprecations = $this->loadCollectingDeprecations([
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

        $this->assertConfigResolverParameterValue("user_preferences.$key", $groupValue, self::SITEACCESS);
        self::assertSame(
            [
                self::DEPRECATION_PREFIX . sprintf(
                    'An empty "user_preferences.%s" value is ignored and does not clear the value inherited from the SiteAccess group. Configuring it is deprecated and will be rejected in 6.0. Set the wanted values or remove the key.',
                    $key
                ),
            ],
            $deprecations
        );
    }

    /**
     * @dataProvider provideIncompleteDateTimeFormat
     *
     * @param array<string, string> $format
     */
    public function testIncompleteDateTimeFormatIsDeprecated(
        string $key,
        array $format
    ): void {
        $deprecations = $this->loadCollectingDeprecations([
            'system' => [
                self::SITEACCESS => [
                    'user_preferences' => [
                        $key => $format,
                    ],
                ],
            ],
        ]);

        self::assertSame(
            [
                self::DEPRECATION_PREFIX . sprintf(
                    'Configuring "user_preferences.%s" without both "date_format" and "time_format" is deprecated and will be rejected in 6.0. The missing format is not taken from the defaults, it resolves to null. Set both "date_format" and "time_format".',
                    $key
                ),
            ],
            $deprecations
        );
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

    public function testAdditionalTranslationsAreCanonicalized(): void
    {
        $deprecations = $this->loadCollectingDeprecations([
            'system' => [
                self::SITEACCESS => [
                    'user_preferences' => [
                        'additional_translations' => ['de_DE', 'en-US', '', null],
                    ],
                ],
            ],
        ]);

        $this->assertConfigResolverParameterValue(
            'user_preferences.additional_translations',
            ['de_DE', 'en_US'],
            self::SITEACCESS
        );
        self::assertSame(
            [
                self::DEPRECATION_PREFIX . 'Locale "en-US" in "user_preferences.additional_translations" is deprecated and will be rejected in 6.0. Use "en_US" instead.',
            ],
            $deprecations
        );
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
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function provideDateTimeFormat(): iterable
    {
        yield 'full_datetime_format' => ['full_datetime_format', ['date_format' => 'dd LLLL yyyy', 'time_format' => 'HH:mm']];
        yield 'short_datetime_format' => ['short_datetime_format', ['date_format' => 'yy/MM/dd', 'time_format' => 'HH:mm']];
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function provideIncompleteDateTimeFormat(): iterable
    {
        yield 'full without time_format' => ['full_datetime_format', ['date_format' => 'dd/MM/yyyy']];
        yield 'full without date_format' => ['full_datetime_format', ['time_format' => 'HH:mm']];
        yield 'short without time_format' => ['short_datetime_format', ['date_format' => 'dd/MM/yyyy']];
        yield 'short without date_format' => ['short_datetime_format', ['time_format' => 'HH:mm']];
    }

    /**
     * Returns the deprecations this package triggers while the configuration is processed.
     *
     * @param array<string, mixed> $configuration
     *
     * @return list<string>
     */
    private function loadCollectingDeprecations(array $configuration): array
    {
        $deprecations = [];
        set_error_handler(
            static function (
                int $type,
                string $message
            ) use (&$deprecations): bool {
                if (str_starts_with($message, self::DEPRECATION_PREFIX)) {
                    $deprecations[] = $message;
                }

                return true;
            },
            E_USER_DEPRECATED
        );

        try {
            $this->load($configuration);
        } finally {
            restore_error_handler();
        }

        return $deprecations;
    }
}
