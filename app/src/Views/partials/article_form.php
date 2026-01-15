<?php
use App\Models\ArticleModel;

/** @var ArticleModel|null $article */
$article = $article ?? null;
$isEdit = $article !== null && $article->id !== null;
?>
<form method="POST" action="<?php echo $isEdit ? '/articles/' . htmlspecialchars($article->id) . '/update' : '/articles/create'; ?>" class="article-form">
    <?php if (isset($error)): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="form-group">
        <label for="title">Title *</label>
        <input type="text" id="title" name="title" value="<?php echo $article ? htmlspecialchars($article->title) : ''; ?>" required>
    </div>
    
    <div class="form-group">
        <label for="author">Author *</label>
        <input type="text" id="author" name="author" value="<?php echo $article ? htmlspecialchars($article->author) : ''; ?>" required>
    </div>
    
    <div class="form-group">
        <label for="content">Content *</label>
        <textarea id="content" name="content" rows="10" required><?php echo $article ? htmlspecialchars($article->content) : ''; ?></textarea>
    </div>
    
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo $article->id; ?>">
    <?php endif; ?>
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Update' : 'Create'; ?> Article</button>
        <a href="/articles" class="btn btn-secondary">Cancel</a>
    </div>
</form>

