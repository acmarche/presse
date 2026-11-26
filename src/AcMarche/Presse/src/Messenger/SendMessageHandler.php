<?php

namespace AcMarche\Presse\Messenger;

use AcMarche\Presse\Entity\Destinataire;
use AcMarche\Presse\Repository\DestinataireRepository;
use AcMarche\Presse\Repository\MessageRepository;
use AcMarche\Presse\Service\MailerPresse;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SendMessageHandler
{
    public function __construct(
        private readonly MailerPresse $mailerPresse,
        private readonly DestinataireRepository $destinataireRepository,
        private readonly MessageRepository $messageRepository,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(SendMessage $sendMessage): void
    {
        $message = $this->messageRepository->find($sendMessage->messageId);
        if ($message === null || $message->sended) {
            return;
        }

        $email = $this->mailerPresse->generateMessage($message);

        foreach ($this->destinataireRepository->findAllWantNotification() as $recipient) {
            $this->sendEmail($email, $recipient);
        }

        $message->sended = true;
        $this->messageRepository->flush();
    }

    private function sendEmail(TemplatedEmail $templatedEmail, Destinataire $recipient): void
    {
        $templatedEmail->to($recipient->email);
        try {
            $this->mailer->send($templatedEmail);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Presse: message mail failed for '.$recipient->email.': '.$e->getMessage());
        }
    }
}
