<?php
declare(strict_types=1);

use Blog\Controllers\AdminController;
use Blog\Controllers\AuthController;
use Blog\Controllers\FrontController;
use Blog\Controllers\ProfileController;
use Blog\Core\Controller;
use Blog\Core\HttpException;
use Blog\Core\Router;
use Blog\Core\Session;

spl_autoload_register(static function (string $class): void {
	$prefix = 'Blog\\';
	if (!str_starts_with($class, $prefix)) {
		return;
	}

	$file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
	if (is_file($file)) {
		require $file;
	}
});

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/src/Core/helpers.php';

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
if (str_ends_with($scriptDirectory, '/public')) {
	$scriptDirectory = substr($scriptDirectory, 0, -7);
}
define('APP_BASE_PATH', $scriptDirectory === '/' || $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/'));

Session::start();
$router = new Router();

$router->add('GET', '/', static fn(array $params) => (new FrontController())->home());
$router->add('GET', '/article/{slug}', static fn(array $params) => (new FrontController())->article($params['slug']));
$router->add('POST', '/article/{slug}/comment', static fn(array $params) => (new FrontController())->comment($params['slug']));

$router->add('GET', '/register', static fn(array $params) => (new AuthController())->registerForm());
$router->add('POST', '/register', static fn(array $params) => (new AuthController())->register());
$router->add('GET', '/login', static fn(array $params) => (new AuthController())->loginForm());
$router->add('POST', '/login', static fn(array $params) => (new AuthController())->login());
$router->add('POST', '/logout', static fn(array $params) => (new AuthController())->logout());
$router->add('GET', '/profile', static fn(array $params) => (new ProfileController())->show());
$router->add('POST', '/profile', static fn(array $params) => (new ProfileController())->update());

$router->add('GET', '/admin', static fn(array $params) => (new AdminController())->dashboard());
$router->add('GET', '/admin/articles', static fn(array $params) => (new AdminController())->articles());
$router->add('GET', '/admin/articles/create', static fn(array $params) => (new AdminController())->createArticleForm());
$router->add('POST', '/admin/articles/create', static fn(array $params) => (new AdminController())->createArticle());
$router->add('GET', '/admin/articles/{id}/edit', static fn(array $params) => (new AdminController())->editArticleForm((int) $params['id']));
$router->add('POST', '/admin/articles/{id}/edit', static fn(array $params) => (new AdminController())->updateArticle((int) $params['id']));
$router->add('POST', '/admin/articles/{id}/delete', static fn(array $params) => (new AdminController())->deleteArticle((int) $params['id']));
$router->add('GET', '/admin/categories', static fn(array $params) => (new AdminController())->categories());
$router->add('POST', '/admin/categories', static fn(array $params) => (new AdminController())->saveCategory());
$router->add('POST', '/admin/categories/{id}/delete', static fn(array $params) => (new AdminController())->deleteCategory((int) $params['id']));
$router->add('GET', '/admin/comments', static fn(array $params) => (new AdminController())->comments());
$router->add('POST', '/admin/comments/{id}/moderate', static fn(array $params) => (new AdminController())->moderateComment((int) $params['id']));
$router->add('POST', '/admin/comments/{id}/delete', static fn(array $params) => (new AdminController())->deleteComment((int) $params['id']));
$router->add('GET', '/admin/users', static fn(array $params) => (new AdminController())->users());
$router->add('POST', '/admin/users/{id}', static fn(array $params) => (new AdminController())->updateUser((int) $params['id']));
$router->add('POST', '/admin/users/{id}/delete', static fn(array $params) => (new AdminController())->deleteUser((int) $params['id']));

try {
	$router->dispatch();
} catch (HttpException $exception) {
	Controller::errorPage($exception->getCode(), $exception->getMessage());
} catch (Throwable $exception) {
	error_log((string) $exception);
	Controller::errorPage(500, 'Une erreur inattendue est survenue.');
}
