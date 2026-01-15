<?php

namespace App\Controllers;

use App\Services\IArticleService;
use App\Services\ArticleService;
use App\ViewModels\ArticlesViewModel;
use App\ViewModels\ArticleViewModel;
use App\Models\ArticleModel;

class ArticleController
{
    private IArticleService $articleService;
    
    public function __construct()
    {
        $this->articleService = new ArticleService();
    }

    public function index($vars = [])
    {
        $articles = $this->articleService->getAll();
        $vm = new ArticlesViewModel($articles);
        require __DIR__ . '/../Views/articles/index.php';
    }

    public function get($vars = [])
    {
        $id = (int)($vars['id'] ?? 0);
        $article = $this->articleService->get($id);
        
        if (!$article) {
            http_response_code(404);
            echo 'Article not found';
            return;
        }
        
        $vm = new ArticleViewModel($article);
        require __DIR__ . '/../Views/articles/get.php';
    }

    public function create($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $article = new ArticleModel();
            $article->title = $_POST['title'] ?? '';
            $article->content = $_POST['content'] ?? '';
            $article->author = $_POST['author'] ?? '';
            $article->datetime = date('Y-m-d H:i:s');
            
            if (empty($article->title) || empty($article->content) || empty($article->author)) {
                $error = 'All fields are required';
                require __DIR__ . '/../Views/articles/create.php';
                return;
            }
            
            $this->articleService->create($article);
            header('Location: /articles');
            exit;
        }
        
        require __DIR__ . '/../Views/articles/create.php';
    }

    public function update($vars = [])
    {
        $id = (int)($vars['id'] ?? 0);
        $article = $this->articleService->get($id);
        
        if (!$article) {
            http_response_code(404);
            echo 'Article not found';
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $article->title = $_POST['title'] ?? '';
            $article->content = $_POST['content'] ?? '';
            $article->author = $_POST['author'] ?? '';
            
            if (empty($article->title) || empty($article->content) || empty($article->author)) {
                $error = 'All fields are required';
                $vm = new ArticleViewModel($article);
                require __DIR__ . '/../Views/articles/update.php';
                return;
            }
            
            $this->articleService->update($article);
            header('Location: /articles');
            exit;
        }
        
        $vm = new ArticleViewModel($article);
        require __DIR__ . '/../Views/articles/update.php';
    }

    public function delete($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $this->articleService->delete($id);
            header('Location: /articles');
            exit;
        }
        
        header('Location: /articles');
        exit;
    }
}
