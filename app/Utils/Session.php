<?php
declare(strict_types=1);

namespace app\Utils;

/**
 * Petit wrapper autour de la session PHP natif.
 * Remplace le plugin flight/session non présent dans composer.json.
 */
class Session
{
	public function __construct(array $options = [])
	{
		if (session_status() === PHP_SESSION_NONE) {
			$name   = $options['name'] ?? 'PHPSESSID';
			session_name($name);
			if (!empty($options['save_path'])) {
				session_save_path($options['save_path']);
			}
			if (isset($options['secure'])) {
				ini_set('session.cookie_secure', $options['secure'] ? '1' : '0');
			}
			ini_set('session.cookie_httponly', ($options['httponly'] ?? true) ? '1' : '0');
			ini_set('session.cookie_samesite', $options['samesite'] ?? 'Lax');
			session_start();
		}
	}

	public function get(string $key, mixed $default = null): mixed
	{
		return $_SESSION[$key] ?? $default;
	}

	public function set(string $key, mixed $value): void
	{
		$_SESSION[$key] = $value;
	}

	public function has(string $key): bool
	{
		return isset($_SESSION[$key]);
	}

	public function delete(string $key): void
	{
		unset($_SESSION[$key]);
	}

	public function destroy(): void
	{
		$_SESSION = [];
		if (session_status() === PHP_SESSION_ACTIVE) {
			session_destroy();
		}
	}

	public function regenerateId(bool $deleteOldSession = false): void
	{
		session_regenerate_id($deleteOldSession);
	}
}
