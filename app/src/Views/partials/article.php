<?php
use App\Models\ArticleModel;

/** @var ArticleModel $article */
?>
<div class="article">
    <h2><?php echo htmlspecialchars($article->title); ?></h2>
    <div class="article-meta">
        <strong>Author:</strong> <?php echo htmlspecialchars($article->author); ?>
        <?php if ($article->datetime): ?>
            | <strong>Date:</strong> <?php echo htmlspecialchars($article->datetime); ?>
        <?php endif; ?>
    </div>
    <div class="article-content">
        <?php echo nl2br(htmlspecialchars($article->content)); ?>
    </div>
</div>

