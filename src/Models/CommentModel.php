<?php
declare(strict_types=1);

namespace Blog\Models;

use Blog\Core\Model;

final class CommentModel extends Model
{
    public function approvedForArticle(int $articleId): array
    {
        $statement = $this->db->prepare(
            "SELECT id, author_name, content, created_at FROM comments
             WHERE article_id = :article_id AND status = 'APPROVED'
             ORDER BY created_at ASC, id ASC"
        );
        $statement->execute(['article_id' => $articleId]);
        return $statement->fetchAll();
    }

    public function createPending(int $articleId, ?int $userId, string $name, ?string $email, string $content): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO comments (article_id, user_id, author_name, author_email, content, status)
             VALUES (:article_id, :user_id, :author_name, :author_email, :content, 'PENDING')"
        );
        $statement->execute([
            'article_id' => $articleId,
            'user_id' => $userId,
            'author_name' => $name,
            'author_email' => $email,
            'content' => $content,
        ]);
    }

    public function allForAdmin(?string $status = null): array
    {
        $sql = 'SELECT c.id, c.author_name, c.author_email, c.content, c.status, c.created_at,
                       a.title AS article_title, a.slug AS article_slug, u.username AS account_name
                FROM comments c
                INNER JOIN articles a ON a.id = c.article_id
                LEFT JOIN users u ON u.id = c.user_id';
        $params = [];
        if (in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true)) {
            $sql .= ' WHERE c.status = :status';
            $params['status'] = $status;
        }
        $sql .= " ORDER BY CASE c.status WHEN 'PENDING' THEN 0 ELSE 1 END, c.created_at DESC";
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function moderate(int $id, string $status, int $moderatorId): void
    {
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true)) {
            return;
        }
        $statement = $this->db->prepare(
            'UPDATE comments SET status = :status, moderated_by = :moderated_by,
                 moderated_at = :moderated_at WHERE id = :id'
        );
        $statement->execute([
            'status' => $status,
            'moderated_by' => $status === 'PENDING' ? null : $moderatorId,
            'moderated_at' => $status === 'PENDING' ? null : date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM comments WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM comments');
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function countPending(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM comments WHERE status = :status');
        $statement->execute(['status' => 'PENDING']);
        return (int) $statement->fetchColumn();
    }
}
