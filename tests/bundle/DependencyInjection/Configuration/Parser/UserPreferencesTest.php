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
    private const SITEACCESS = 'ibexa_demo_site';
    private const SITEACCESS_GROUP = 'ibexa_demo_group';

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
                    ],
                ],
            ],
        ]);

        $this->assertConfigResolverParameterValue("user_preferences.$key", $groupValue, self::SITEACCESS);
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
        $this->load([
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
}
