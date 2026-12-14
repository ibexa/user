<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\User\Strategy;

use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Core\FieldType\TextLine\Value as TextLineValue;
use Ibexa\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use Ibexa\User\Strategy\DefaultThumbnailStrategy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

#[CoversClass(DefaultThumbnailStrategy::class)]
final class DefaultThumbnailStrategyTest extends TestCase
{
    private const INITIALS_ROUTE_NAME = 'ibexa.user.default_profile_image.initials';

    private const INITIALS_ROUTE_PATH = '/user/default_profile_image/initials.svg';

    private DefaultThumbnailStrategy $strategy;

    protected function setUp(): void
    {
        $routes = new RouteCollection();
        $routes->add(self::INITIALS_ROUTE_NAME, new Route(self::INITIALS_ROUTE_PATH));

        $this->strategy = new DefaultThumbnailStrategy(
            new UrlGenerator($routes, new RequestContext()),
            ['first_name', 'last_name']
        );
    }

    #[DataProvider('provideForTestGetThumbnail')]
    public function testGetThumbnail(
        string $firstName,
        string $lastName,
        string $expectedInitials
    ): void {
        $thumbnail = $this->strategy->getThumbnail(
            $this->createContentType(true),
            [
                $this->createField('last_name', $lastName),
                $this->createField('first_name', $firstName),
            ]
        );

        self::assertNotNull($thumbnail);
        self::assertSame('image/svg+xml', $thumbnail->mimeType);
        self::assertSame(
            self::INITIALS_ROUTE_PATH . '?initials=' . rawurlencode($expectedInitials) . '#profile_image',
            $thumbnail->resource
        );
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideForTestGetThumbnail(): iterable
    {
        yield 'ASCII names' => ['Anna', 'Nowak', 'AN'];

        yield 'lower-case ASCII names' => ['anna', 'nowak', 'AN'];

        yield 'non-ASCII names' => ['Łucja', 'Żak', 'ŁŻ'];

        yield 'lower-case non-ASCII names' => ['łucja', 'żak', 'ŁŻ'];

        yield 'empty last name' => ['Łucja', '', 'Ł'];
    }

    public function testGetThumbnailReturnsNullForNonUserContentType(): void
    {
        self::assertNull(
            $this->strategy->getThumbnail(
                $this->createContentType(false),
                [
                    $this->createField('first_name', 'Łucja'),
                    $this->createField('last_name', 'Ostrowska'),
                ]
            )
        );
    }

    private function createContentType(bool $isUser): ContentType
    {
        $fieldDefinitions = [
            new FieldDefinition(['identifier' => 'first_name', 'fieldTypeIdentifier' => 'ibexa_string']),
            new FieldDefinition(['identifier' => 'last_name', 'fieldTypeIdentifier' => 'ibexa_string']),
        ];

        if ($isUser) {
            $fieldDefinitions[] = new FieldDefinition([
                'identifier' => 'user_account',
                'fieldTypeIdentifier' => 'ibexa_user',
            ]);
        }

        return new ContentType([
            'fieldDefinitions' => new FieldDefinitionCollection($fieldDefinitions),
        ]);
    }

    private function createField(
        string $fieldDefIdentifier,
        string $value
    ): Field {
        return new Field([
            'fieldDefIdentifier' => $fieldDefIdentifier,
            'value' => new TextLineValue($value),
        ]);
    }
}
