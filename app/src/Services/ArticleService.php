<?php

namespace App\Services;

use App\Services\IArticleService;
use App\Repositories\IArticleRepository;
use App\Repositories\ArticleRepository;
use App\Models\ArticleModel;

class ArticleService implements IArticleService
{
    private IArticleRepository $articleRepository;

    public function __construct()
    {
        $this->articleRepository = new ArticleRepository();
    }

    public function getAll(): array
    {
        return $this->articleRepository->getAll();
    }

    public function create(ArticleModel $article): void
    {
        $this->articleRepository->create($article);
    }

    public function get(int $id): ?ArticleModel
    {
        return $this->articleRepository->get($id);
    }

    public function update(ArticleModel $article): void
    {
        $this->articleRepository->update($article);
    }

    public function delete(int $id): void
    {
        $this->articleRepository->delete($id);
    }
}

