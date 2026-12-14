<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\User\Migration;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Migrations\MigrationsRepository;
use Doctrine\Migrations\Version\Version;
use Ibexa\Bundle\DoctrineMigrations\Comparator\IbexaMigrationComparator;
use Ibexa\Bundle\RepositoryInstaller\Migration\RenameSchemaTo5_0Migration;
use Ibexa\Bundle\User\Migration\RemoveInvalidDateTimeFormatPreferencesMigration;
use Ibexa\Contracts\DoctrineMigrations\Migrations\IbexaOnlyMigrationsRepository;
use Ibexa\Tests\Integration\User\IbexaKernelTestCase;
use Ibexa\User\UserSetting\Setting\DateTimeFormatSerializer;
use Ibexa\User\UserSetting\Setting\Value\DateTimeFormat;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(RemoveInvalidDateTimeFormatPreferencesMigration::class)]
final class RemoveInvalidDateTimeFormatPreferencesMigrationTest extends IbexaKernelTestCase
{
    private const string TABLE = 'ibexa_user_preference';
    private const int USER_ID = 9001;

    public function testRemovesOnlyPreferencesWithoutDateOrTimeFormat(): void
    {
        $this->insertPreference('full_datetime_format', $this->serialize(null, null));
        $this->insertPreference('short_datetime_format', $this->serialize('dd/MM/yyyy', 'HH:mm'));
        $this->insertPreference('timezone', $this->serialize(null, null));
        $this->insertPreference('short_datetime_format', $this->serialize(null, 'HH:mm'), self::USER_ID + 1);
        $this->insertPreference('full_datetime_format', $this->serialize('LLLL dd, yyyy', null), self::USER_ID + 1);

        $this->migrate();

        self::assertEqualsCanonicalizing(
            [
                [self::USER_ID, 'short_datetime_format'],
                [self::USER_ID, 'timezone'],
            ],
            $this->fetchPreferences()
        );
    }

    /**
     * Core renames "ezpreferences" to "ibexa_user_preference" in 5.0.0. This migration deletes from the new name, so it
     * must run after the rename on every upgrade path.
     */
    public function testRunsAfterCoreSchemaRenameTo50(): void
    {
        self::assertGreaterThan(
            0,
            (new IbexaMigrationComparator())->compare(
                new Version(RemoveInvalidDateTimeFormatPreferencesMigration::class),
                new Version(RenameSchemaTo5_0Migration::class)
            )
        );
    }

    private function migrate(): void
    {
        $connection = self::getDoctrineConnection();
        $schema = $connection->createSchemaManager()->introspectSchema();

        // Loaded the way ibexa:doctrine:migrations:migrate discovers it, which proves the service is registered.
        $repository = self::getContainer()->get(IbexaOnlyMigrationsRepository::SERVICE_ID);
        self::assertInstanceOf(MigrationsRepository::class, $repository);
        $migration = $repository->getMigration(new Version(RemoveInvalidDateTimeFormatPreferencesMigration::class))->getMigration();
        $migration->up($schema);

        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }

    /**
     * Stores the value the way the Locale user settings form does, so the test fails if the serializer output and the
     * migration patterns drift apart.
     */
    private function serialize(
        ?string $dateFormat,
        ?string $timeFormat
    ): string {
        $value = (new DateTimeFormatSerializer())->serialize(new DateTimeFormat($dateFormat, $timeFormat));
        self::assertNotNull($value);

        return $value;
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
            [ArrayParameterType::INTEGER]
        );

        return array_map(static fn (array $row): array => [(int) $row[0], $row[1]], $rows);
    }
}
