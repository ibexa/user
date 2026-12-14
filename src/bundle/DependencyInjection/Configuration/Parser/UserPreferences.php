<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Bundle\User\DependencyInjection\Configuration\Parser;

use Closure;
use Ibexa\Bundle\Core\DependencyInjection\Configuration\AbstractParser;
use Ibexa\Bundle\Core\DependencyInjection\Configuration\SiteAccessAware\ContextualizerInterface;
use Locale;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/**
 * Configuration parser for user preferences.
 *
 * Example configuration:
 * ```yaml
 * ezpublish:
 *   system:
 *      default: # configuration per siteaccess or siteaccess group
 *          user_preferences:
 *              additional_translations: ['en_US', 'en_GB']
 *              short_datetime_format:
 *                  date_format: 'dd/mm/yyy'
 *                  time_format: 'hh:mm'
 *              full_datetime_format:
 *                  date_format: 'dd/mm/yyy'
 *                  time_format: 'hh:mm'
 *              allowed_short_date_formats:
 *                  'label for dd/MM/yyyy' ; 'dd/MM/yyyy"
 *                  'label for MM/dd/yyyy' ; 'MM/dd/yyyy"
 *              allowed_short_time_formats:
 *                  'label for HH:mm' : 'HH:mm",
 *                  'label for hh:mm a' : 'hh:mm a'
 *              allowed_full_date_formats:
 *                  'label for dd/MM/yyyy' ; 'dd/MM/yyyy"
 *                  'label for MM/dd/yyyy' ; 'MM/dd/yyyy"
 *              allowed_full_time_formats:
 *                  'label for HH:mm' : 'HH:mm",
 *                  'label for hh:mm a' : 'hh:mm a'
 * ```
 */
class UserPreferences extends AbstractParser
{
    private const string DEPRECATION_PACKAGE = 'ibexa/user';
    private const string DEPRECATION_VERSION = '5.0.12';

    public function addSemanticConfig(NodeBuilder $nodeBuilder): void
    {
        $nodeBuilder
            ->arrayNode('user_preferences')
                ->info('User Preferences configuration.')
                ->children()
                    ->arrayNode('additional_translations')
                        ->info('Additional translations to display on the preferred language list.')
                        ->example(['en_US', 'en_GB'])
                        // Locale names and the request locale use the underscored form ("en_US"), not "en-US".
                        // Empty entries are dropped, since canonicalize() turns them into the server's default locale.
                        ->beforeNormalization()
                            ->ifArray()
                            ->then(static fn (array $locales): array => array_map(
                                self::canonicalizeLocale(...),
                                array_values(array_filter(
                                    $locales,
                                    static fn ($locale): bool => $locale !== null && $locale !== ''
                                ))
                            ))
                        ->end()
                        ->prototype('scalar')->end()
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('additional_translations'))->end()
                    ->end()
                    ->arrayNode('full_datetime_format')
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('full_datetime_format'))->end()
                        ->validate()
                            ->ifTrue(static fn (array $format): bool => $format !== [] && !isset($format['date_format'], $format['time_format']))
                            ->then(self::deprecateIncompleteDateTimeFormat('full_datetime_format'))
                        ->end()
                        ->children()
                            ->scalarNode('date_format')
                                ->info('The date format')
                                ->example('dd/MM/yyyy')
                            ->end()
                            ->scalarNode('time_format')
                                ->info('The time format')
                                ->example('hh:mm')
                            ->end()
                        ->end()
                    ->end()
                    ->arrayNode('short_datetime_format')
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('short_datetime_format'))->end()
                        ->validate()
                            ->ifTrue(static fn (array $format): bool => $format !== [] && !isset($format['date_format'], $format['time_format']))
                            ->then(self::deprecateIncompleteDateTimeFormat('short_datetime_format'))
                        ->end()
                        ->children()
                            ->scalarNode('date_format')
                                ->info('The date format')
                                ->example('dd/MM/yyyy')
                            ->end()
                            ->scalarNode('time_format')
                                ->info('The time format')
                                ->example('hh:mm')
                            ->end()
                        ->end()
                    ->end()
                    ->arrayNode('allowed_short_date_formats')
                        ->info('List of allowed short date formats.')
                        ->example(['label dd/MM/yyyy' => 'dd/MM/yyyy', 'label for mm/dd/yyyy' => 'mm/dd/yyyy '])
                        ->prototype('scalar')->end()
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('allowed_short_date_formats'))->end()
                    ->end()
                    ->arrayNode('allowed_short_time_formats')
                        ->info('List of allowed short time formats.')
                        ->example(['label hh:mm' => 'hh:mm', 'label for HH:mm' => 'HH:mm'])
                        ->prototype('scalar')->end()
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('allowed_short_time_formats'))->end()
                    ->end()
                    ->arrayNode('allowed_full_date_formats')
                        ->info('List of allowed full date formats.')
                        ->example(['label dd/MM/yyyy' => 'dd/MM/yyyy', 'label for mm/dd/yyyy' => 'mm/dd/yyyy '])
                        ->prototype('scalar')->end()
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('allowed_full_date_formats'))->end()
                    ->end()
                    ->arrayNode('allowed_full_time_formats')
                        ->info('List of allowed full time formats.')
                        ->example(['label hh:mm' => 'hh:mm', 'label for HH:mm' => 'HH:mm'])
                        ->prototype('scalar')->end()
                        ->validate()->ifEmpty()->then(self::deprecateEmptyValue('allowed_full_time_formats'))->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $scopeSettings
     * @param string $currentScope
     */
    public function mapConfig(
        array &$scopeSettings,
        $currentScope,
        ContextualizerInterface $contextualizer
    ): void {
        if (empty($scopeSettings['user_preferences'])) {
            return;
        }

        $settings = $scopeSettings['user_preferences'];
        foreach ($settings as $key => $value) {
            // Lists arrive empty when not configured in this scope. They must not replace the inherited values.
            if ($value === []) {
                continue;
            }

            $contextualizer->setContextualParameter(
                "user_preferences.$key",
                $currentScope,
                $value
            );
        }
    }

    private static function canonicalizeLocale(string $locale): string
    {
        $canonicalLocale = Locale::canonicalize($locale);
        if ($canonicalLocale !== $locale) {
            trigger_deprecation(
                self::DEPRECATION_PACKAGE,
                self::DEPRECATION_VERSION,
                'Locale "%s" in "user_preferences.additional_translations" is deprecated and will be rejected in 6.0. Use "%s" instead.',
                $locale,
                $canonicalLocale
            );
        }

        return $canonicalLocale;
    }

    /**
     * An empty value cannot be told from an unset one in mapConfig(), so it never clears an inherited value.
     *
     * @return Closure(array<mixed>): array<mixed>
     */
    private static function deprecateEmptyValue(string $key): Closure
    {
        return static function (array $value) use ($key): array {
            trigger_deprecation(
                self::DEPRECATION_PACKAGE,
                self::DEPRECATION_VERSION,
                'An empty "user_preferences.%s" value is ignored and does not clear the value inherited from the SiteAccess group. Configuring it is deprecated and will be rejected in 6.0. Set the wanted values or remove the key.',
                $key
            );

            return $value;
        };
    }

    /**
     * The configured array replaces the default one as a whole, so a missing format resolves to null.
     *
     * @return Closure(array<string, mixed>): array<string, mixed>
     */
    private static function deprecateIncompleteDateTimeFormat(string $key): Closure
    {
        return static function (array $format) use ($key): array {
            trigger_deprecation(
                self::DEPRECATION_PACKAGE,
                self::DEPRECATION_VERSION,
                'Configuring "user_preferences.%s" without both "date_format" and "time_format" is deprecated and will be rejected in 6.0. The missing format is not taken from the defaults, it resolves to null. Set both "date_format" and "time_format".',
                $key
            );

            return $format;
        };
    }
}
