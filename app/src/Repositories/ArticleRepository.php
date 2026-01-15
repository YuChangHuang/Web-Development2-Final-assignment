<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Repositories\IArticleRepository;
use App\Models\ArticleModel;

class ArticleRepository extends Repository implements IArticleRepository
{
    public function getAll(): array
    {
        $sql = 'SELECT id, title, content, author, datetime FROM article ORDER BY datetime DESC';
        $result = $this->getConnection()->query($sql);
        return $result->fetchAll(\PDO::FETCH_CLASS, ArticleModel::class);
    }

    public function create(ArticleModel $article): void
    {
        $sql = 'INSERT INTO article (title, content, author, datetime) VALUES (:title, :content, :author, :datetime)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':title', $article->title);
        $stmt->bindValue(':content', $article->content);
        $stmt->bindValue(':author', $article->author);
        $datetime = $article->datetime ?? date('Y-m-d H:i:s');
        $stmt->bindValue(':datetime', $datetime);
        $stmt->execute();
    }

    public function get(int $id): ?ArticleModel
    {
        $sql = 'SELECT id, title, content, author, datetime FROM article WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(ArticleModel::class);
        return $result ?: null;
    }

    public function update(ArticleModel $article): void
    {
        $sql = 'UPDATE article SET title = :title, content = :content, author = :author, datetime = :datetime WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $article->id, \PDO::PARAM_INT);
        $stmt->bindValue(':title', $article->title);
        $stmt->bindValue(':content', $article->content);
        $stmt->bindValue(':author', $article->author);
        $stmt->bindValue(':datetime', $article->datetime ?? date('Y-m-d H:i:s'));
        $stmt->execute();
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM article WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
    }
}
