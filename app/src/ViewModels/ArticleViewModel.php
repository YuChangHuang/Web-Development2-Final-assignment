<?php

namespace App\ViewModels;

use App\Models\ArticleModel;

class ArticleViewModel
{
    /**
     * @var ArticleModel
     */
    public ArticleModel $article;

    public function __construct(ArticleModel $article)
    {
        $this->article = $article;
    }
}

