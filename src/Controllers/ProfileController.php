<?php
declare(strict_types=1);

namespace Blog\Controllers;

use Blog\Core\Controller;
use Blog\Core\Session;
use Blog\Models\UserModel;
use PDOException;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $user = $this->requireLogin();
        $account = (new UserModel())->findById((int) $user['id']);
        if ($account === null || !(bool) $account['is_active']) {
            Session::logout();
            throw new \Blog\Core\HttpException(403, 'Ce compte est indisponible.');
        }
        $this->render('front/profile', ['account' => $account]);
    }

    public function update(): void
    {
        $this->verifyPost();
        $sessionUser = $this->requireLogin();
        $users = new UserModel();
        $account = $users->findById((int) $sessionUser['id']);
        if ($account === null || !(bool) $account['is_active']) {
            Session::logout();
            throw new \Blog\Core\HttpException(403, 'Ce compte est indisponible.');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        if (strlen($username) < 3 || strlen($username) > 50 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254) {
            Session::flash('error', 'Vérifiez le pseudo (3 à 50 caractères) et l’adresse e-mail.');
            $this->redirect('/profile');
        }
        if ($users->emailOrUsernameInUse($email, $username, (int) $sessionUser['id'])) {
            Session::flash('error', 'Ce pseudo ou cette adresse e-mail est déjà utilisé.');
            $this->redirect('/profile');
        }

        $passwordToSave = null;
        if ($newPassword !== '') {
            if (!password_verify($currentPassword, $account['password_hash'])) {
                Session::flash('error', 'Le mot de passe actuel est incorrect.');
                $this->redirect('/profile');
            }
            if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
                Session::flash('error', 'Le nouveau mot de passe doit contenir entre 8 et 72 caractères.');
                $this->redirect('/profile');
            }
            $passwordToSave = $newPassword;
        }

        try {
            $users->updateProfile((int) $sessionUser['id'], $username, $email, $passwordToSave);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                Session::flash('error', 'Ce pseudo ou cette adresse e-mail est déjà utilisé.');
                $this->redirect('/profile');
            }
            throw $exception;
        }

        $updated = $users->findById((int) $sessionUser['id']);
        if ($updated !== null) {
            Session::login($updated);
        }
        Session::flash('success', 'Votre profil a été mis à jour.');
        $this->redirect('/profile');
    }
}
