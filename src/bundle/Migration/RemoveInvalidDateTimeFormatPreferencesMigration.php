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
 *
 * The 4.6 version of this class cleans "ezpreferences" with target version 4.6.34. In 5.0 it targets a 5.0 release,
 * so it runs after core RenameSchemaTo5_0Migration (5.0.0) has renamed the table to "ibexa_user_preference".
 * An install that ran the 4.6 version has the class recorded as executed and skips it.
 */
final class RemoveInvalidDateTimeFormatPreferencesMigration extends AbstractSqlMigration implements IbexaMigrationInterface
{
    public function getDescription(): string
    {
        return 'Removes date and time format user preferences saved without a date or time format';
    }

    public static function getTargetVersion(): string
    {
        return '5.0.12';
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

        // DateTimeFormatSerializer writes json_encode() output: "date_format" first, "time_format" last, no whitespace.
        $this->addSqlFile(__DIR__ . '/sql/remove-invalid-datetime-format-preferences-ibexa_user_preference.sql');
    }
}
