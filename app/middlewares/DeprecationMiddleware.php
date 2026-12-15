<?php

declare(strict_types=1);

namespace app\middlewares;

class DeprecationMiddleware
{
    public function before(array $params): void
    {
    }

    public function after(array $params): void
    {
        $response = \Flight::app()->response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2/produits>; rel="successor-version"');
    }
}