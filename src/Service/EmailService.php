<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Form\DTO\Message;
use App\Security\Email as EmailUtils;
use App\Utils\Exceptions\UncheckedException;
use App\Utils\HasEmailGetter;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Component\Mime\Email;

class EmailService
{
    public function __construct(
        #[Autowire(env: 'CONTACT_EMAIL')]
        private readonly string $contactEmail,
        private readonly MailerInterface $mailer,
        private readonly BodyRendererInterface $bodyRenderer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function send(
        string $subject,
        string $contents,
        string $recipient = '',
        string $attachedJsonData = '',
        bool $bccSelf = false,
    ): void {
        $email = new Email()
            ->subject($subject)
            ->text($contents)
        ;

        if (EmailUtils::isValid($recipient)) {
            $email->to($recipient);

            if ($bccSelf) {
                $email->bcc($this->contactEmail);
            }
        } else {
            $email->to($this->contactEmail);
        }

        if ('' !== $attachedJsonData) {
            $email->attach($attachedJsonData, 'data.json', 'application/json');
        }

        $this->sendRaw($email);
    }

    public function sendRaw(Email $email): void // TODO: Make private again
    {
        $email->from($this->contactEmail);

        if ($email instanceof TemplatedEmail) {
            $this->bodyRenderer->render($email);
        }

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $exception) {
            // We rely on the messenger. If it's not working, everything is broken.
            // Fail the request, make user aware, don't bother with a helpful message.
            $this->logger->emergency('Failed to send email.', ['exception' => $exception]);
            throw new UncheckedException($exception);
        }
    }

    /** @param array<string, mixed> $context */
    public function sendTemplated(
        string|HasEmailGetter|null $to,
        string $subject,
        string $textTemplate,
        array $context = [],
        string|HasEmailGetter $replyTo = '',
    ): void {
        if (null === $to) {
            $to = $this->contactEmail;
        } elseif ($to instanceof HasEmailGetter) {
            $to = $to->getEmail();
        }

        $email = new TemplatedEmail()
            ->to($to)
            ->subject($subject)
            ->textTemplate('emails/'.$textTemplate)
            ->context($context)
        ;

        if ($replyTo instanceof HasEmailGetter) {
            $replyTo = $replyTo->getEmail();
        }

        if ('' !== $replyTo) {
            $email->replyTo($replyTo);
        }

        $this->sendRaw($email);
    }
}
