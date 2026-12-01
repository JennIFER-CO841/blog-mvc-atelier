<?php
declare(strict_types=1);

namespace Blog\Core;

use Blog\Models\UserModel;
use RuntimeException;

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'layouts/site'): void
    {
        $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';
        $layoutFile = dirname(__DIR__) . '/Views/' . $layout . '.php';
        if (!is_file($viewFile) || !is_file($layoutFile)) {
            throw new RuntimeException('Template introuvable.');
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();
        require $layoutFile;
    }

    protected function redirect(string $path, int $status = 303): never
    {
        header('Location: ' . url($path), true, $status);
        exit;
    }

    protected function requireLogin(): array
    {
        $user = Session::user();
        if ($user === null) {
            Session::flash('error', 'Connectez-vous pour accéder à cette page.');
            $this->redirect('/login');
        }

        $freshUser = (new UserModel())->findById((int) $user['id']);
        if ($freshUser === null || !(bool) $freshUser['is_active']) {
            Session::logout();
            Session::flash('error', 'Votre compte est indisponible.');
            $this->redirect('/login');
        }

        Session::refreshUser($freshUser);
        return Session::user() ?? $freshUser;
    }

    protected function requireStaff(): array
    {
        $user = $this->requireLogin();
        if (!in_array($user['role'], ['ADMIN', 'AUTHOR'], true)) {
            throw new HttpException(403, 'Vous n’avez pas les droits nécessaires.');
        }
        return $user;
    }

    protected function requireAdmin(): array
    {
        $user = $this->requireLogin();
        if ($user['role'] !== 'ADMIN') {
            throw new HttpException(403, 'Cette action est réservée à l’administration.');
        }
        return $user;
    }

    protected function verifyPost(): void
    {
        Session::verifyCsrf($_POST['_csrf'] ?? null);
    }

    public static function errorPage(int $status, string $message): void
    {
        http_response_code($status);
        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $title = match ($status) {
            403 => 'Accès refusé',
            404 => 'Page introuvable',
            419 => 'Formulaire expiré',
            default => 'Une erreur est survenue',
        };
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeTitle . '</title><body><main><h1>' . $safeTitle . '</h1><p>' . $safeMessage . '</p><a href="' . htmlspecialchars(url('/'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Retour à l’accueil</a></main></body></html>';
    }
}
