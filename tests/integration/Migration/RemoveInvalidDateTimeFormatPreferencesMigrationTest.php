<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\User\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\Migrations\MigrationsRepository;
use Doctrine\Migrations\Version\Version;
use Ibexa\Bundle\User\Migration\RemoveInvalidDateTimeFormatPreferencesMigration;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaOnlyMigrationsRepository;
use Ibexa\Tests\Integration\User\IbexaKernelTestCase;

/**
 * @covers \Ibexa\Bundle\User\Migration\RemoveInvalidDateTimeFormatPreferencesMigration
 */
final class RemoveInvalidDateTimeFormatPreferencesMigrationTest extends IbexaKernelTestCase
{
    private const TABLE = 'ezpreferences';
    private const USER_ID = 9001;

    public function testRemovesOnlyPreferencesWithoutDateOrTimeFormat(): void
    {
        $this->insertPreference('full_datetime_format', '{"date_format":null,"time_format":null}');
        $this->insertPreference('short_datetime_format', '{"date_format":"dd\/MM\/yyyy","time_format":"HH:mm"}');
        $this->insertPreference('timezone', '{"date_format":null,"time_format":null}');
        $this->insertPreference('short_datetime_format', '{"date_format":null,"time_format":"HH:mm"}', self::USER_ID + 1);
        $this->insertPreference('full_datetime_format', '{"date_format":"LLLL dd, yyyy","time_format":null}', self::USER_ID + 1);

        $this->migrate();

        self::assertEqualsCanonicalizing(
            [
                [self::USER_ID, 'short_datetime_format'],
                [self::USER_ID, 'timezone'],
            ],
            $this->fetchPreferences()
        );
    }

    private function migrate(): void
    {
        $connection = self::getDoctrineConnection();
        $schema = $connection->getSchemaManager()->createSchema();

        // Loaded the way ibexa:doctrine:migrations:migrate discovers it, which proves the service is registered.
        $repository = self::getContainer()->get(IbexaOnlyMigrationsRepository::SERVICE_ID);
        self::assertInstanceOf(MigrationsRepository::class, $repository);
        $migration = $repository->getMigration(new Version(RemoveInvalidDateTimeFormatPreferencesMigration::class))->getMigration();
        $migration->up($schema);

        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }

    private function insertPreference(
        string $name,
        string $value,
        int $userId = self::USER_ID
    ): void {
        self::getDoctrineConnection()->insert(self::TABLE, [
            'user_id' => $userId,
            'name' => $name,
            'value' => $value,
        ]);
    }

    /**
     * @return array<int, array{int, mixed}>
     */
    private function fetchPreferences(): array
    {
        $rows = self::getDoctrineConnection()->fetchAllNumeric(
            'SELECT user_id, name FROM ' . self::TABLE . ' WHERE user_id IN (?)',
            [[self::USER_ID, self::USER_ID + 1]],
            [Connection::PARAM_INT_ARRAY]
        );

        return array_map(static fn (array $row): array => [(int) $row[0], $row[1]], $rows);
    }
}
