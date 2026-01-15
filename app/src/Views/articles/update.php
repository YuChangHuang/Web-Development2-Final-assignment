<?php
use App\ViewModels\ArticleViewModel;

/** @var ArticleViewModel $vm */
$title = 'Edit Article: ' . htmlspecialchars($vm->article->title);
require __DIR__ . '/../partials/header.php';
?>

<h1>Edit Article</h1>

<?php 
$article = $vm->article;
require __DIR__ . '/../partials/article_form.php'; 
?>

<?php require __DIR__ . '/../partials/footer.php'; ?>

