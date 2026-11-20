<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\QrCodeRiddle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A riddle answered by scanning the QR code the designers put up on site. Its token is drawn
 * by the server, so the form only holds the fields every riddle has.
 *
 * @extends AbstractType<QrCodeRiddle>
 */
final class QrCodeRiddleType extends AbstractType
{
    public function getParent(): string
    {
        return RiddleType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => QrCodeRiddle::class]);
    }
}
