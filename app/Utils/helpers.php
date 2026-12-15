<?php

declare(strict_types=1);

use app\Utils\Lang;

if (!function_exists('t')) {
    /** Raccourci pour les vues : t('nav.dashboard'). */
    function t(string $key, array $params = []): string
    {
        return Lang::t($key, $params);
    }
}
