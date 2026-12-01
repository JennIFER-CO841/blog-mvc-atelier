<?php
declare(strict_types=1);

namespace Blog\Controllers;

use Blog\Core\Controller;
use Blog\Core\HttpException;
use Blog\Core\Session;
use Blog\Models\ArticleModel;
use Blog\Models\CategoryModel;
use Blog\Models\CommentModel;
use Blog\Models\UserModel;

final class FrontController extends Controller
{
    public function home(): void
    {
        $categoryValue = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
        $search = trim((string) ($_GET['q'] ?? ''));
        $search = substr($search, 0, 100);
        $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
        $result = (new ArticleModel())->publishedPage(max(1, $page), 6, $categoryValue ?: null, $search);

        $this->render('front/home', [
            'articles' => $result['items'],
            'pagination' => $result,
            'categories' => (new CategoryModel())->all(),
            'selectedCategory' => $categoryValue ?: null,
            'search' => $search,
        ]);
    }

    public function article(string $slug): void
    {
        $article = (new ArticleModel())->findPublishedBySlug($slug);
        if ($article === null) {
            throw new HttpException(404, 'Cet article est introuvable.');
        }

        $this->render('front/article', [
            'article' => $article,
            'comments' => (new CommentModel())->approvedForArticle((int) $article['id']),
            'user' => Session::user(),
        ]);
    }

    public function comment(string $slug): void
    {
        $this->verifyPost();
        $article = (new ArticleModel())->findPublishedBySlug($slug);
        if ($article === null) {
            throw new HttpException(404, 'Cet article est introuvable.');
        }

        $user = Session::user();
        if ($user !== null) {
            $freshUser = (new UserModel())->findById((int) $user['id']);
            if ($freshUser === null || !(bool) $freshUser['is_active']) {
                Session::logout();
                Session::flash('error', 'Votre compte est indisponible.');
                $this->redirect('/login');
            }
            Session::refreshUser($freshUser);
            $user = Session::user();
        }
        $name = $user['username'] ?? trim((string) ($_POST['author_name'] ?? ''));
        $email = $user === null ? trim((string) ($_POST['author_email'] ?? '')) : null;
        $content = trim((string) ($_POST['content'] ?? ''));
        if ($name === '' || strlen($name) > 100 || strlen($content) < 2 || strlen($content) > 5000) {
            Session::flash('error', 'Vérifiez votre nom et le contenu du commentaire (2 à 5 000 caractères).');
            $this->redirect('/article/' . rawurlencode($slug) . '#comment-form');
        }
        if ($user === null && ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254)) {
            Session::flash('error', 'Saisissez une adresse e-mail valide.');
            $this->redirect('/article/' . rawurlencode($slug) . '#comment-form');
        }

        (new CommentModel())->createPending(
            (int) $article['id'],
            $user === null ? null : (int) $user['id'],
            $name,
            $email === '' ? null : $email,
            $content
        );
        Session::flash('success', 'Votre commentaire a été envoyé et sera visible après modération.');
        $this->redirect('/article/' . rawurlencode($slug) . '#comments');
    }
}
