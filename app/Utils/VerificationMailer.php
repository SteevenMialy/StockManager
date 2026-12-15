<?php

declare(strict_types=1);

namespace app\utils;

use app\models\EmailVerification;

/** Rédige et envoie les e-mails liés à la vérification d'adresse. */
final class VerificationMailer
{
    public function __construct(private Mailer $mailer)
    {
    }

    /** Lien envoyé à l'inscription (ou renvoyé) pour confirmer l'adresse du compte. */
    public function sendAccountVerification(string $name, string $email, string $token): void
    {
        $body = "Bonjour {$name},\n\n"
            . "Merci pour votre inscription sur StockManager. Pour confirmer votre adresse e-mail, ouvrez ce lien "
            . '(valable ' . EmailVerification::TOKEN_LIFETIME_HOURS . " heures, utilisable une seule fois) :\n\n"
            . $this->mailer->url('/verifier-email/' . $token) . "\n\n"
            . "Tant que l'adresse n'est pas confirmée, vous pouvez consulter la boutique mais pas passer commande.\n"
            . "Si vous n'êtes pas à l'origine de cette inscription, ignorez cet e-mail.";

        $this->mailer->send($email, 'Confirmez votre adresse e-mail', $body);
    }

    /** Lien envoyé à la nouvelle adresse lors d'un changement d'adresse. */
    public function sendEmailChange(string $name, string $newEmail, string $token): void
    {
        $body = "Bonjour {$name},\n\n"
            . "Vous avez demandé à utiliser cette adresse pour votre compte StockManager. Pour confirmer, ouvrez ce lien "
            . '(valable ' . EmailVerification::TOKEN_LIFETIME_HOURS . " heures, utilisable une seule fois) :\n\n"
            . $this->mailer->url('/verifier-email/' . $token) . "\n\n"
            . "Votre ancienne adresse reste active tant que celle-ci n'est pas confirmée.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.";

        $this->mailer->send($newEmail, 'Confirmez votre nouvelle adresse e-mail', $body);
    }

    /** Prévient l'ancienne adresse qu'un changement a été demandé (sans lien). */
    public function notifyOldAddress(string $name, string $oldEmail, string $newEmail): void
    {
        $body = "Bonjour {$name},\n\n"
            . "Un changement d'adresse e-mail a été demandé pour votre compte StockManager, vers : {$newEmail}\n"
            . "Votre adresse actuelle reste utilisée tant que la nouvelle n'est pas confirmée.\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, connectez-vous, annulez le changement depuis votre profil "
            . "et changez votre mot de passe.";

        $this->mailer->send($oldEmail, 'Demande de changement d\'adresse e-mail', $body);
    }
}
