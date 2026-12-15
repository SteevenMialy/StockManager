<?php

declare(strict_types=1);

namespace app\Utils;

final class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        \Flight::app()->json($data, $code);
    }

    public static function erreur($message, int $code): void
    {
        if (is_array($message)) {
            \Flight::app()->json(['erreur' => $message], $code);
        } else {
            \Flight::app()->json(['erreur' => $message], $code);
        }
    }

    public static function erreurStructuree(string $code, string $message, int $status, array $champs = []): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }
        \Flight::app()->json(['erreur' => $erreur], $status);
    }
}
