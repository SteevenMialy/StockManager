<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class AuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$session = $this->app->session();
		if (!$session->has('user')) {
			$this->app->redirect('/login', 302, true);
		}
	}
}
