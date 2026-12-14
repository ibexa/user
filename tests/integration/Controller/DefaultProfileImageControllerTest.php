<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\User\Controller;

use DOMDocument;
use Ibexa\Bundle\User\Controller\DefaultProfileImageController;
use Ibexa\Tests\Integration\User\IbexaKernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(DefaultProfileImageController::class)]
final class DefaultProfileImageControllerTest extends IbexaKernelTestCase
{
    #[DataProvider('provideForTestInitialsAction')]
    public function testInitialsAction(
        string $initials,
        string $expectedInitials
    ): void {
        $controller = self::getServiceByClassName(DefaultProfileImageController::class);

        $response = $controller->initialsAction(
            Request::create('/user/default_profile_image/initials.svg', 'GET', ['initials' => $initials])
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('image/svg+xml', $response->headers->get('Content-Type'));
        self::assertSame($expectedInitials, $this->getRenderedInitials($response));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideForTestInitialsAction(): iterable
    {
        yield 'ASCII initials' => ['AN', 'AN'];

        yield 'two-byte first initial' => ['ŁO', 'ŁO'];

        yield 'three-byte initials' => ['李王', '李王'];

        yield 'more than two non-ASCII characters' => ['ŁŻÓ', 'ŁŻ'];

        yield 'no initials' => ['', ''];
    }

    private function getRenderedInitials(Response $response): string
    {
        $document = new DOMDocument();
        self::assertTrue($document->loadXML((string)$response->getContent()));

        $text = $document->getElementsByTagName('text')->item(0);
        self::assertNotNull($text);

        return trim($text->textContent);
    }
}
