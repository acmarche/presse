<?php

namespace AcMarche\Presse\Messenger;

use AcMarche\Presse\Entity\Destinataire;
use AcMarche\Presse\Repository\AlbumRepository;
use AcMarche\Presse\Repository\DestinataireRepository;
use AcMarche\Presse\Service\MailerPresse;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SendAlbumHandler
{
    public function __construct(
        private readonly MailerPresse $mailerPresse,
        private readonly AlbumRepository $albumRepository,
        private readonly DestinataireRepository $destinataireRepository,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(SendAlbum $sendAlbum): void
    {
        $album = $this->albumRepository->find($sendAlbum->albumId);
        if ($album === null || $album->sended) {
            return;
        }

        $messageBase = $this->mailerPresse->generateMessageForAlbum($album, false);
        $messageWithAttachments = $this->mailerPresse->generateMessageForAlbum($album, true);

        foreach ($this->destinataireRepository->findAllWantNotification() as $recipient) {
            $email = $recipient->attachment ? $messageWithAttachments : $messageBase;
            $this->sendEmail($email, $recipient);
        }

        $album->sended = true;
        $this->albumRepository->flush();
    }

    private function sendEmail(TemplatedEmail $templatedEmail, Destinataire $recipient): void
    {
        $templatedEmail->to($recipient->email);
        try {
            $this->mailer->send($templatedEmail);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Presse: album mail failed for '.$recipient->email.': '.$e->getMessage());
        }
    }
}
