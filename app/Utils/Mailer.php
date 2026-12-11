<?php

declare(strict_types=1);

namespace app\utils;

use RuntimeException;

/**
 * Envoi d'e-mail simulé : chaque message est ajouté à un fichier de log
 * (par défaut app/log/mails.log) au lieu d'être réellement envoyé.
 * Ce fichier est ignoré par Git car il contient des liens à jeton.
 */
final class Mailer
{
    public function __construct(private string $logFile, private string $appUrl)
    {
    }

    /** Construit une URL absolue à partir de l'URL configurée (jamais depuis l'en-tête Host). */
    public function url(string $path): string
    {
        return rtrim($this->appUrl, '/') . '/' . ltrim($path, '/');
    }

    public function send(string $to, string $subject, string $body): void
    {
        $directory = dirname($this->logFile);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier des e-mails simulés.');
        }

        $message = sprintf(
            "==================== %s ====================\nÀ : %s\nSujet : %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $body
        );

        if (file_put_contents($this->logFile, $message, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d\'écrire l\'e-mail simulé.');
        }
    }
}
