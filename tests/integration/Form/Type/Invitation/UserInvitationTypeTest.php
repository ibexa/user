<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\User\Form\Type\Invitation;

use Ibexa\Contracts\Core\Repository\Values\User\Limitation\RoleLimitation;
use Ibexa\Contracts\Core\Repository\Values\User\Limitation\SectionLimitation;
use Ibexa\Contracts\Core\Repository\Values\User\Limitation\SubtreeLimitation;
use Ibexa\Tests\Integration\User\IbexaKernelTestCase;
use Ibexa\User\Form\Data\UserInvitationData;
use Ibexa\User\Form\Type\Invitation\UserInvitationType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

#[CoversClass(UserInvitationType::class)]
#[CoversClass(UserInvitationData::class)]
final class UserInvitationTypeTest extends IbexaKernelTestCase
{
    private const INVITEE_EMAIL = 'invitee@example.com';
    private const SITEACCESS = 'eng';
    private const STANDARD_SECTION_ID = 1;
    private const SUBTREE_PATH = '/1/2/';

    protected function setUp(): void
    {
        self::setAdministratorUser();
    }

    public function testSubmitWithoutLimitation(): void
    {
        $form = $this->submitForm(['limitation_type' => '0']);

        self::assertNull($this->getValidData($form)->getRoleLimitation());
    }

    /**
     * @param array<string, mixed> $overrides
     * @param class-string<RoleLimitation> $expectedClass
     * @param array<int|string> $expectedValues
     */
    #[DataProvider('provideForSubmitWithLimitation')]
    public function testSubmitWithLimitation(
        array $overrides,
        string $expectedClass,
        array $expectedValues
    ): void {
        $form = $this->submitForm($overrides);

        $limitation = $this->getValidData($form)->getRoleLimitation();

        self::assertInstanceOf($expectedClass, $limitation);
        // assertSame, not assertEquals: '1' for 1 must fail
        self::assertSame($expectedValues, $limitation->limitationValues);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, class-string<RoleLimitation>, array<int|string>}>
     */
    public static function provideForSubmitWithLimitation(): iterable
    {
        yield 'section limitation' => [
            ['limitation_type' => '1', 'sections' => [(string)self::STANDARD_SECTION_ID]],
            SectionLimitation::class,
            [self::STANDARD_SECTION_ID],
        ];

        yield 'subtree limitation' => [
            ['limitation_type' => '2', 'location_path' => self::SUBTREE_PATH],
            SubtreeLimitation::class,
            [self::SUBTREE_PATH],
        ];
    }

    #[DataProvider('provideForInvalidRequiredField')]
    public function testSubmitWithInvalidRequiredFieldShowsValidationError(
        string $field,
        ?string $value
    ): void {
        $form = $this->submitForm([$field => $value, 'limitation_type' => '0']);

        self::assertTrue($form->isSubmitted());
        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get($field)->getErrors());
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideForInvalidRequiredField(): iterable
    {
        yield 'empty email' => ['email', ''];
        yield 'unknown site access' => ['siteaccess', 'removed_site'];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return FormInterface<UserInvitationData|null>
     */
    private function submitForm(array $overrides): FormInterface
    {
        $role = self::getRoleService()->loadRoleByIdentifier('Editor');
        $userGroup = self::getUserService()->loadUserGroupByRemoteId(self::EDITORS_GROUP_REMOTE_ID);

        $formFactory = self::getServiceByClassName(FormFactoryInterface::class);
        $form = $formFactory->create(UserInvitationType::class, null, ['csrf_protection' => false]);
        $form->submit($overrides + [
            'email' => self::INVITEE_EMAIL,
            'siteaccess' => self::SITEACCESS,
            'role' => (string)$role->id,
            'user_group' => (string)$userGroup->id,
        ]);

        return $form;
    }

    /**
     * @param FormInterface<UserInvitationData|null> $form
     */
    private function getValidData(FormInterface $form): UserInvitationData
    {
        self::assertTrue($form->isSubmitted());
        self::assertTrue($form->isValid(), (string)$form->getErrors(true));

        $data = $form->getData();
        self::assertInstanceOf(UserInvitationData::class, $data);
        self::assertSame(self::INVITEE_EMAIL, $data->getEmail());
        self::assertSame(self::SITEACCESS, $data->getSiteaccess()->name);
        self::assertNotNull($data->getRole());
        self::assertSame('Editor', $data->getRole()->identifier);
        self::assertNotNull($data->getUserGroup());
        self::assertSame(self::EDITORS_GROUP_REMOTE_ID, $data->getUserGroup()->contentInfo->remoteId);

        return $data;
    }
}
