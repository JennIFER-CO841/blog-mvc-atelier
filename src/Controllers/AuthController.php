<?php
declare(strict_types=1);

namespace Blog\Controllers;

use Blog\Core\Controller;
use Blog\Core\Session;
use Blog\Models\UserModel;
use PDOException;

final class AuthController extends Controller
{
    public function registerForm(): void
    {
        if (Session::user() !== null) {
            $this->redirect('/profile');
        }
        $this->render('front/register', ['title' => 'Créer un compte']);
    }

    public function register(): void
    {
        $this->verifyPost();
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (strlen($username) < 3 || strlen($username) > 50) {
            Session::flash('error', 'Le pseudo doit contenir entre 3 et 50 caractères.');
            $this->redirect('/register');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254) {
            Session::flash('error', 'Saisissez une adresse e-mail valide.');
            $this->redirect('/register');
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            Session::flash('error', 'Le mot de passe doit contenir entre 8 et 72 caractères.');
            $this->redirect('/register');
        }

        $users = new UserModel();
        if ($users->emailOrUsernameInUse($email, $username)) {
            Session::flash('error', 'Ce pseudo ou cette adresse e-mail est déjà utilisé.');
            $this->redirect('/register');
        }
        try {
            $id = $users->create($username, $email, $password);
            $user = $users->findById($id);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                Session::flash('error', 'Ce pseudo ou cette adresse e-mail est déjà utilisé.');
                $this->redirect('/register');
            }
            throw $exception;
        }

        if ($user !== null) {
            Session::login($user);
        }
        Session::flash('success', 'Votre compte a été créé. Bienvenue !');
        $this->redirect('/');
    }

    public function loginForm(): void
    {
        if (Session::user() !== null) {
            $this->redirect('/profile');
        }
        $this->render('front/login', ['title' => 'Connexion']);
    }

    public function login(): void
    {
        $this->verifyPost();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $user = (new UserModel())->findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            Session::flash('error', 'Adresse e-mail ou mot de passe incorrect.');
            $this->redirect('/login');
        }
        if (!(bool) $user['is_active']) {
            Session::flash('error', 'Ce compte est désactivé. Contactez l’administration.');
            $this->redirect('/login');
        }

        Session::login($user);
        Session::flash('success', 'Vous êtes connecté.');
        $this->redirect('/');
    }

    public function logout(): void
    {
        $this->verifyPost();
        Session::logout();
        Session::flash('success', 'Vous êtes déconnecté.');
        $this->redirect('/');
    }
}
