<?php
use App\ViewModels\ArticleViewModel;

/** @var ArticleViewModel $vm */
$title = htmlspecialchars($vm->article->title);
require __DIR__ . '/../partials/header.php';
?>

<h1>Article Details</h1>

<?php require __DIR__ . '/../partials/article.php'; ?>

<div class="article-actions">
    <a href="/articles/<?php echo $vm->article->id; ?>/update" class="btn btn-primary">Edit</a>
    <form method="POST" action="/articles/<?php echo $vm->article->id; ?>/delete" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this article?');">
        <input type="hidden" name="id" value="<?php echo $vm->article->id; ?>">
        <button type="submit" class="btn btn-danger">Delete</button>
    </form>
    <a href="/articles" class="btn btn-secondary">Back to List</a>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>

