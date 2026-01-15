<?php
$title = 'Articles';
require __DIR__ . '/../partials/header.php';
?>

<h1>Articles</h1>

<div class="article-actions-top">
    <a href="/articles/create" class="btn btn-primary">Create New Article</a>
</div>

<?php
use App\ViewModels\ArticlesViewModel;

/** @var ArticlesViewModel $vm */
if (empty($vm->articles)) { ?>
    <p>No articles found.</p>
<?php } else {
    foreach ($vm->articles as $article) { ?>
        <div class="article-item">
            <h2><a href="/articles/<?php echo $article->id; ?>"><?php echo htmlspecialchars($article->title); ?></a></h2>
            <div class="article-meta">
                <strong>Author:</strong> <?php echo htmlspecialchars($article->author); ?>
                <?php if ($article->datetime): ?>
                    | <strong>Date:</strong> <?php echo htmlspecialchars($article->datetime); ?>
                <?php endif; ?>
            </div>
            <div class="article-content-preview">
                <?php echo nl2br(htmlspecialchars(substr($article->content, 0, 200))); ?>
                <?php if (strlen($article->content) > 200): ?>...<?php endif; ?>
            </div>
            <div class="article-item-actions">
                <a href="/articles/<?php echo $article->id; ?>" class="btn btn-sm btn-info">View</a>
                <a href="/articles/<?php echo $article->id; ?>/update" class="btn btn-sm btn-primary">Edit</a>
                <form method="POST" action="/articles/<?php echo $article->id; ?>/delete" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this article?');">
                    <input type="hidden" name="id" value="<?php echo $article->id; ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </div>
            <hr>
        </div>
    <?php }
} ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>
