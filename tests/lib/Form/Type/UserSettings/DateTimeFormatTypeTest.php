<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\User\Form\Type\UserSettings;

use Ibexa\User\Form\Type\UserSettings\DateTimeFormatType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

#[CoversClass(DateTimeFormatType::class)]
final class DateTimeFormatTypeTest extends TestCase
{
    /**
     * @param array{date_format: string, time_format: string} $data
     */
    #[DataProvider('provideEmptyFormat')]
    public function testEmptyFormatIsRejected(
        array $data,
        string $emptyField
    ): void {
        $form = $this->createForm();
        $form->submit($data);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get($emptyField)->getErrors());
    }

    public function testValidFormatIsAccepted(): void
    {
        $form = $this->createForm();
        $form->submit(['date_format' => 'dd/MM/yyyy', 'time_format' => 'HH:mm']);

        self::assertTrue($form->isValid());
    }

    public function testNoBlankOptionIsOffered(): void
    {
        $view = $this->createForm()->createView();

        self::assertNull($view->children['date_format']->vars['placeholder']);
        self::assertNull($view->children['time_format']->vars['placeholder']);
    }

    /**
     * @return iterable<string, array{array{date_format: string, time_format: string}, string}>
     */
    public static function provideEmptyFormat(): iterable
    {
        yield 'date' => [['date_format' => '', 'time_format' => 'HH:mm'], 'date_format'];
        yield 'time' => [['date_format' => 'dd/MM/yyyy', 'time_format' => ''], 'time_format'];
    }

    /**
     * @return FormInterface<array{date_format: string|null, time_format: string|null}|null>
     */
    private function createForm(): FormInterface
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();

        return $formFactory->create(DateTimeFormatType::class, null, [
            'date_format_choices' => ['dd/mm/yyyy' => 'dd/MM/yyyy'],
            'time_format_choices' => ['hh:mm' => 'HH:mm'],
        ]);
    }
}
