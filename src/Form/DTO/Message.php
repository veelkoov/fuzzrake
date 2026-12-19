<?php

declare(strict_types=1);

namespace App\Form\DTO;

use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Validator\Constraints as Assert;

#[AsFormType]
class Message
{
    public const int MAX_LENGTH = 5000;

    #[FormField(TextareaType::class, [
        'label' => 'Message',
    ])]
    #[Assert\Length(min: 3, max: self::MAX_LENGTH, minMessage: 'Make sure to write the message here.',
        maxMessage: 'Your message is too long. Consider providing a short summary, and we\'ll clarify all the details in the follow-up emails exchange.',
    )]
    public string $contents = '';
}
