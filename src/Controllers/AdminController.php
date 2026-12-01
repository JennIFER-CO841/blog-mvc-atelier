<?php
declare(strict_types=1);

namespace Blog\Controllers;

use Blog\Core\Controller;
use Blog\Core\HttpException;
use Blog\Core\MarkdownRenderer;
use Blog\Core\Session;
use Blog\Core\Upload;
use UnexpectedValueException;
use Blog\Models\ArticleModel;
use Blog\Models\CategoryModel;
use Blog\Models\CommentModel;
use Blog\Models\UserModel;
use InvalidArgumentException;
use PDOException;

final class AdminController extends Controller
{
    private ArticleModel $articles;
    private CategoryModel $categoriesModel;
    private CommentModel $commentsModel;
    private UserModel $usersModel;

    public function __construct()
    {
        $this->articles = new ArticleModel();
        $this->categoriesModel = new CategoryModel();
        $this->commentsModel = new CommentModel();
        $this->usersModel = new UserModel();
    }

    public function dashboard(): void
    {
        $this->requireStaff();
        $this->render('admin/dashboard', [
            'stats' => [
                'articles' => $this->articles->countAll(),
                'comments' => $this->commentsModel->countAll(),
                'pendingComments' => $this->commentsModel->countPending(),
                'users' => $this->usersModel->countAll(),
                'categories' => $this->categoriesModel->countAll(),
            ],
            'pending' => $this->commentsModel->allForAdmin('PENDING'),
        ], 'layouts/admin');
    }

    public function articles(): void
    {
        $this->requireStaff();
        $this->render('admin/articles', ['articles' => $this->articles->allForAdmin()], 'layouts/admin');
    }

    public function createArticleForm(): void
    {
        $this->requireStaff();
        $this->render('admin/article-form', [
            'article' => null,
            'categories' => $this->categoriesModel->all(),
            'formAction' => '/admin/articles/create',
        ], 'layouts/admin');
    }

    public function createArticle(): void
    {
        $this->verifyPost();
        $user = $this->requireStaff();
        $newCover = null;
        try {
            $data = $this->validatedArticleData();
            $newCover = Upload::storeCover($_FILES['cover_image'] ?? []);
            $data['cover_image'] = $newCover;
            $this->articles->create($data, (int) $user['id']);
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            Upload::remove($newCover);
            Session::flash('error', $exception->getMessage());
            $this->redirect('/admin/articles/create');
        } catch (PDOException $exception) {
            Upload::remove($newCover);
            throw $exception;
        }
        Session::flash('success', 'L’article a été créé.');
        $this->redirect('/admin/articles');
    }

    public function editArticleForm(int $id): void
    {
        $this->requireStaff();
        $article = $this->articles->findForAdmin($id);
        if ($article === null) {
            throw new HttpException(404, 'Cet article est introuvable.');
        }
        $this->render('admin/article-form', [
            'article' => $article,
            'categories' => $this->categoriesModel->all(),
            'formAction' => '/admin/articles/' . $id . '/edit',
        ], 'layouts/admin');
    }

    public function updateArticle(int $id): void
    {
        $this->verifyPost();
        $this->requireStaff();
        $existing = $this->articles->findForAdmin($id);
        if ($existing === null) {
            throw new HttpException(404, 'Cet article est introuvable.');
        }

        $newCover = null;
        try {
            $data = $this->validatedArticleData($existing);
            $newCover = Upload::storeCover($_FILES['cover_image'] ?? []);
            $data['cover_image'] = $newCover ?? $existing['cover_image'];
            $this->articles->update($id, $data);
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            Upload::remove($newCover);
            Session::flash('error', $exception->getMessage());
            $this->redirect('/admin/articles/' . $id . '/edit');
        } catch (PDOException $exception) {
            Upload::remove($newCover);
            throw $exception;
        }

        if ($newCover !== null) {
            Upload::remove($existing['cover_image']);
        }
        Session::flash('success', 'L’article a été mis à jour.');
        $this->redirect('/admin/articles');
    }

    public function deleteArticle(int $id): void
    {
        $this->verifyPost();
        $this->requireStaff();
        $article = $this->articles->findForAdmin($id);
        if ($article !== null) {
            $this->articles->delete($id);
            Upload::remove($article['cover_image']);
        }
        Session::flash('success', 'L’article a été supprimé.');
        $this->redirect('/admin/articles');
    }

    public function categories(): void
    {
        $this->requireStaff();
        $this->render('admin/categories', ['categories' => $this->categoriesModel->all()], 'layouts/admin');
    }

    public function saveCategory(): void
    {
        $this->verifyPost();
        $this->requireStaff();
        $idValue = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $id = $idValue === false || (int) $idValue < 1 ? null : (int) $idValue;
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || strlen($name) > 100 || strlen($description) > 500) {
            Session::flash('error', 'Le nom est obligatoire (100 caractères maximum) et la description est limitée à 500 caractères.');
            $this->redirect('/admin/categories');
        }
        try {
            $this->categoriesModel->save($id, $name, $description === '' ? null : $description);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                Session::flash('error', 'Une catégorie portant ce nom existe déjà.');
                $this->redirect('/admin/categories');
            }
            throw $exception;
        }
        Session::flash('success', 'La catégorie a été enregistrée.');
        $this->redirect('/admin/categories');
    }

    public function deleteCategory(int $id): void
    {
        $this->verifyPost();
        $this->requireStaff();
        $this->categoriesModel->delete($id);
        Session::flash('success', 'La catégorie a été supprimée. Les articles associés restent disponibles sans catégorie.');
        $this->redirect('/admin/categories');
    }

    public function comments(): void
    {
        $this->requireStaff();
        $status = strtoupper(trim((string) ($_GET['status'] ?? '')));
        $status = in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true) ? $status : null;
        $this->render('admin/comments', [
            'comments' => $this->commentsModel->allForAdmin($status),
            'selectedStatus' => $status,
        ], 'layouts/admin');
    }

    public function moderateComment(int $id): void
    {
        $this->verifyPost();
        $user = $this->requireStaff();
        $status = strtoupper(trim((string) ($_POST['status'] ?? '')));
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true)) {
            throw new HttpException(400, 'Statut de modération invalide.');
        }
        $this->commentsModel->moderate($id, $status, (int) $user['id']);
        Session::flash('success', 'Le commentaire a été modéré.');
        $this->redirect('/admin/comments');
    }

    public function deleteComment(int $id): void
    {
        $this->verifyPost();
        $this->requireStaff();
        $this->commentsModel->delete($id);
        Session::flash('success', 'Le commentaire a été supprimé.');
        $this->redirect('/admin/comments');
    }

    public function users(): void
    {
        $this->requireAdmin();
        $this->render('admin/users', ['users' => $this->usersModel->all()], 'layouts/admin');
    }

    public function updateUser(int $id): void
    {
        $this->verifyPost();
        $admin = $this->requireAdmin();
        if ($id === (int) $admin['id']) {
            Session::flash('error', 'Vous ne pouvez pas modifier votre propre rôle ou désactiver votre compte.');
            $this->redirect('/admin/users');
        }
        $role = strtoupper(trim((string) ($_POST['role'] ?? '')));
        if (!in_array($role, ['USER', 'AUTHOR', 'ADMIN'], true)) {
            throw new HttpException(400, 'Rôle invalide.');
        }
        $targetUser = $this->usersModel->findById($id);
        if ($targetUser === null) {
            throw new HttpException(404, 'Cet utilisateur est introuvable.');
        }
        $isActive = isset($_POST['is_active']);
        if ($targetUser['role'] === 'ADMIN'
            && (bool) $targetUser['is_active']
            && ($role !== 'ADMIN' || !$isActive)
            && $this->usersModel->countActiveAdmins() <= 1
        ) {
            Session::flash('error', 'Impossible de désactiver ou rétrograder le dernier administrateur actif.');
            $this->redirect('/admin/users');
        }
        $this->usersModel->updateRoleAndStatus($id, $role, $isActive);
        Session::flash('success', 'Le compte a été mis à jour.');
        $this->redirect('/admin/users');
    }

    public function deleteUser(int $id): void
    {
        $this->verifyPost();
        $admin = $this->requireAdmin();
        if ($id === (int) $admin['id']) {
            Session::flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            $this->redirect('/admin/users');
        }
        $targetUser = $this->usersModel->findById($id);
        if ($targetUser === null) {
            throw new HttpException(404, 'Cet utilisateur est introuvable.');
        }
        if ($targetUser['role'] === 'ADMIN'
            && (bool) $targetUser['is_active']
            && $this->usersModel->countActiveAdmins() <= 1
        ) {
            Session::flash('error', 'Impossible de supprimer le dernier administrateur actif.');
            $this->redirect('/admin/users');
        }
        $this->usersModel->delete($id);
        Session::flash('success', 'Le compte a été supprimé.');
        $this->redirect('/admin/users');
    }

    private function validatedArticleData(?array $existing = null): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
        $status = strtoupper(trim((string) ($_POST['status'] ?? 'DRAFT')));

        if ($title === '' || strlen($title) > 200) {
            throw new InvalidArgumentException('Le titre est obligatoire et limité à 200 caractères.');
        }
        if (strlen($slug) > 220) {
            throw new InvalidArgumentException('Le slug est limité à 220 caractères.');
        }
        if ($content === '') {
            throw new InvalidArgumentException('Le contenu de l’article est obligatoire.');
        }
        if (strlen($content) > MarkdownRenderer::MAX_BYTES) {
            throw new InvalidArgumentException('Le contenu de l’article ne doit pas dépasser 500 Ko.');
        }
        if ($categoryId === false || (new CategoryModel())->findById((int) $categoryId) === null) {
            throw new InvalidArgumentException('Choisissez une catégorie existante.');
        }
        if (!in_array($status, ['DRAFT', 'PUBLISHED'], true)) {
            throw new InvalidArgumentException('Le statut de publication est invalide.');
        }
        if (strlen($excerpt) > 5000) {
            throw new InvalidArgumentException('L’extrait est limité à 5 000 caractères.');
        }
        if ($excerpt === '') {
            $excerpt = substr(MarkdownRenderer::toPlainText($content), 0, 240);
        }

        $publishedAt = null;
        if ($status === 'PUBLISHED') {
            $publishedAt = !empty($existing['published_at']) ? $existing['published_at'] : date('Y-m-d H:i:s');
        }

        return [
            'title' => $title,
            'slug' => $slug,
            'category_id' => (int) $categoryId,
            'excerpt' => $excerpt,
            'content' => $content,
            'status' => $status,
            'published_at' => $publishedAt,
        ];
    }
}
