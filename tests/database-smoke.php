<?php
declare(strict_types=1);

use Blog\Core\Database;
use Blog\Models\ArticleModel;
use Blog\Models\CategoryModel;
use Blog\Models\CommentModel;
use Blog\Models\UserModel;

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

function ensure(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = Database::connection();
$pdo->beginTransaction();

try {
    $suffix = bin2hex(random_bytes(6));
    $users = new UserModel();
    $categories = new CategoryModel();
    $articles = new ArticleModel();
    $comments = new CommentModel();

    $userId = $users->create('smoke_' . $suffix, 'smoke_' . $suffix . '@example.test', 'SmokeTest123!');
    $user = $users->findById($userId);
    ensure($user !== null && $user['role'] === 'USER', 'New accounts must default to USER.');
    ensure(password_verify('SmokeTest123!', $user['password_hash']), 'User passwords must be hashed correctly.');

    $categories->save(null, 'Smoke ' . $suffix, 'Temporary transaction category.');
    $categoryId = (int) $pdo->lastInsertId();
    ensure($categories->findById($categoryId) !== null, 'Category creation failed.');

    $articleData = [
        'title' => 'Smoke article ' . $suffix,
        'slug' => '',
        'category_id' => $categoryId,
        'excerpt' => 'Smoke excerpt',
        'content' => 'Unique smoke keyword ' . $suffix,
        'cover_image' => null,
        'status' => 'DRAFT',
        'published_at' => null,
    ];
    $articleId = $articles->create($articleData, $userId);
    ensure($articles->findForAdmin($articleId) !== null, 'Draft article creation failed.');
    ensure($articles->publishedPage(1, 6, $categoryId, $suffix)['total'] === 0, 'Draft article appeared publicly.');

    $articleData['status'] = 'PUBLISHED';
    $articleData['published_at'] = date('Y-m-d H:i:s');
    $articles->update($articleId, $articleData);
    $published = $articles->publishedPage(1, 6, $categoryId, $suffix);
    ensure($published['total'] === 1, 'Published article search or category filtering failed.');
    ensure($published['items'][0]['slug'] !== '', 'Article slug was not generated.');

    $comments->createPending($articleId, $userId, 'Smoke visitor', 'smoke@example.test', 'Temporary comment.');
    $commentId = (int) $pdo->lastInsertId();
    ensure($comments->countPending() > 0, 'Pending comment was not counted.');
    $comments->moderate($commentId, 'APPROVED', $userId);
    ensure(count($comments->approvedForArticle($articleId)) === 1, 'Comment approval failed.');

    $users->updateRoleAndStatus($userId, 'AUTHOR', true);
    ensure($users->findById($userId)['role'] === 'AUTHOR', 'User role update failed.');

    $categories->delete($categoryId);
    ensure($articles->findForAdmin($articleId)['category_id'] === null, 'Deleting a category must preserve its article.');
    $users->delete($userId);
    ensure($articles->findForAdmin($articleId)['author_id'] === null, 'Deleting a user must preserve authored articles.');
    ensure(count($comments->approvedForArticle($articleId)) === 1, 'Deleting a user must preserve comments.');

    $articles->delete($articleId);
    ensure($comments->approvedForArticle($articleId) === [], 'Deleting an article must cascade its comments.');

    echo "Database smoke test passed; all test data was rolled back." . PHP_EOL;
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}
