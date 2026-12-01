<?php
declare(strict_types=1);

namespace Blog\Models;

use Blog\Core\Model;
use Blog\Core\Slugger;

final class CategoryModel extends Model
{
    public function all(): array
    {
        $statement = $this->db->prepare('SELECT id, name, slug, description FROM categories ORDER BY name ASC');
        $statement->execute();
        return $statement->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();
        return $category === false ? null : $category;
    }

    public function save(?int $id, string $name, ?string $description): void
    {
        $slug = $this->uniqueSlug($name, $id);
        if ($id === null) {
            $statement = $this->db->prepare('INSERT INTO categories (name, slug, description) VALUES (:name, :slug, :description)');
            $statement->execute(['name' => $name, 'slug' => $slug, 'description' => $description]);
            return;
        }
        $statement = $this->db->prepare('UPDATE categories SET name = :name, slug = :slug, description = :description WHERE id = :id');
        $statement->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM categories');
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Slugger::fromText($name);
        $candidate = $base;
        $suffix = 2;
        while (true) {
            $sql = 'SELECT id FROM categories WHERE slug = :slug';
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
