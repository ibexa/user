<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Bundle\User\Migration;

use DateTimeImmutable;
use Doctrine\DBAL\Schema\Schema;
use Ibexa\Contracts\DoctrineMigrations\Migrations\AbstractSqlMigration;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaMigrationInterface;
use Ibexa\Contracts\DoctrineMigrations\Migrations\SqlPlatform;

/**
 * Removes date and time format preferences saved without a date format or without a time format. The Locale user
 * settings screen stored a missing date format when no date format was offered, and a missing time format when the
 * blank time option was chosen. Both break date and time rendering in the back office. Without the row, the
 * configured default formats apply, so a row missing only one part gets the default for the other part too.
 * The persistence cache keeps serving a deleted row until the cache pool is cleared (upgrade notes).
 */
final class RemoveInvalidDateTimeFormatPreferencesMigration extends AbstractSqlMigration implements IbexaMigrationInterface
{
    private const PREFERENCE_TABLES = ['ibexa_user_preference', 'ezpreferences'];

    public function getDescription(): string
    {
        return 'Removes date and time format user preferences saved without a date or time format';
    }

    public static function getTargetVersion(): string
    {
        return '4.6.34';
    }

    public static function getCreationDate(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-03 00:00:00');
    }

    public function isTransactional(): bool
    {
        return true;
    }

    public function up(Schema $schema): void
    {
        $this->abortIfUnsupportedPlatform(SqlPlatform::MYSQL, SqlPlatform::MARIADB, SqlPlatform::POSTGRESQL, SqlPlatform::SQLITE);

        foreach (self::PREFERENCE_TABLES as $table) {
            if (!$schema->hasTable($table)) {
                continue;
            }

            // DateTimeFormatSerializer writes json_encode() output: "date_format" first, "time_format" last, no whitespace.
            $this->addSql(
                sprintf('DELETE FROM %s WHERE name IN (?, ?) AND (value LIKE ? OR value LIKE ?)', $table),
                ['full_datetime_format', 'short_datetime_format', '{"date_format":null,%', '%,"time_format":null}']
            );
        }
    }
}
