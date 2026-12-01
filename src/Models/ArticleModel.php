<?php
declare(strict_types=1);

namespace Blog\Models;

use Blog\Core\Model;
use Blog\Core\Slugger;
use PDO;

final class ArticleModel extends Model
{
    public function publishedPage(int $page, int $perPage, ?int $categoryId, string $search): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(12, $perPage));
        [$where, $params] = $this->publicFilters($categoryId, $search);
        $condition = implode(' AND ', $where);

        $count = $this->db->prepare('SELECT COUNT(*) FROM articles a WHERE ' . $condition);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $sql = 'SELECT a.id, a.category_id, a.title, a.slug, a.excerpt, a.content, a.cover_image, a.published_at,
                       u.username AS author_name, c.name AS category_name, c.slug AS category_slug
                FROM articles a
                LEFT JOIN users u ON u.id = a.author_id
                LEFT JOIN categories c ON c.id = a.category_id
                WHERE ' . $condition . '
                ORDER BY a.published_at DESC, a.id DESC
                LIMIT :limit OFFSET :offset';
        $statement = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $statement = $this->db->prepare(
            "SELECT a.*, u.username AS author_name, c.name AS category_name, c.slug AS category_slug
             FROM articles a
             LEFT JOIN users u ON u.id = a.author_id
             LEFT JOIN categories c ON c.id = a.category_id
             WHERE a.slug = :slug AND a.status = 'PUBLISHED'
               AND a.published_at IS NOT NULL AND a.published_at <= CURRENT_TIMESTAMP
             LIMIT 1"
        );
        $statement->execute(['slug' => $slug]);
        $article = $statement->fetch();
        return $article === false ? null : $article;
    }

    public function allForAdmin(): array
    {
        $statement = $this->db->prepare(
            'SELECT a.id, a.title, a.slug, a.status, a.published_at, a.updated_at,
                    u.username AS author_name, c.name AS category_name
             FROM articles a
             LEFT JOIN users u ON u.id = a.author_id
             LEFT JOIN categories c ON c.id = a.category_id
               ORDER BY a.updated_at DESC, a.id DESC'
           );
        $statement->execute();
        return $statement->fetchAll();
    }

    public function findForAdmin(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM articles WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $article = $statement->fetch();
        return $article === false ? null : $article;
    }

    public function create(array $data, int $authorId): int
    {
        $slugSource = trim((string) ($data['slug'] ?? '')) ?: (string) $data['title'];
        $slug = $this->uniqueSlug($slugSource);
        $statement = $this->db->prepare(
            'INSERT INTO articles (author_id, category_id, title, slug, excerpt, content, cover_image, status, published_at)
             VALUES (:author_id, :category_id, :title, :slug, :excerpt, :content, :cover_image, :status, :published_at)'
        );
        $statement->execute([
            'author_id' => $authorId,
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => $slug,
            'excerpt' => $data['excerpt'],
            'content' => $data['content'],
            'cover_image' => $data['cover_image'],
            'status' => $data['status'],
            'published_at' => $data['published_at'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = $this->db->prepare(
            'UPDATE articles
             SET category_id = :category_id, title = :title, slug = :slug, excerpt = :excerpt,
                 content = :content, cover_image = :cover_image, status = :status, published_at = :published_at
             WHERE id = :id'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => $this->uniqueSlug(trim((string) ($data['slug'] ?? '')) ?: (string) $data['title'], $id),
            'excerpt' => $data['excerpt'],
            'content' => $data['content'],
            'cover_image' => $data['cover_image'],
            'status' => $data['status'],
            'published_at' => $data['published_at'],
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM articles WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM articles');
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    private function publicFilters(?int $categoryId, string $search): array
    {
        $where = ["a.status = 'PUBLISHED'", 'a.published_at IS NOT NULL', 'a.published_at <= CURRENT_TIMESTAMP'];
        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'a.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }
        $search = trim($search);
        if ($search !== '') {
            $where[] = '(MATCH(a.title, a.content) AGAINST (:fulltext IN NATURAL LANGUAGE MODE)
                         OR a.title LIKE :title_search OR a.content LIKE :content_search)';
            $params[':fulltext'] = $search;
            $params[':title_search'] = '%' . $search . '%';
            $params[':content_search'] = '%' . $search . '%';
        }
        return [$where, $params];
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Slugger::fromText($title);
        $candidate = $base;
        $suffix = 2;
        while (true) {
            $sql = 'SELECT id FROM articles WHERE slug = :slug';
            $params = ['slug' => $candidate];
            if ($ignoreId !== null) {
                $sql .= ' AND id <> :ignore_id';
                $params['ignore_id'] = $ignoreId;
            }
            $statement = $this->db->prepare($sql . ' LIMIT 1');
            $statement->execute($params);
            if ($statement->fetchColumn() === false) {
                return $candidate;
            }
            $candidate = $base . '-' . $suffix++;
        }
    }
}
