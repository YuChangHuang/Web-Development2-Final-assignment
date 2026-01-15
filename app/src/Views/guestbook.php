<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guestbook</title>
    <link rel='stylesheet' href='/assets/css/main.css'>
</head>
<body>
    <h1>Guestbook</h1>
    <a href="/guestbook/manage" style="display: inline-block; margin-bottom: 20px; color: #007bff; text-decoration: none;">Manage Posts →</a>
    
    <?php if(!empty($posts)){ ?>
        <?php foreach ($posts as $post){?>
        <div class="post-box">
            <div class="post-name"><?= htmlspecialchars($post['name']); ?></div>
            <div class="post-message"><?= nl2br(htmlspecialchars($post['message'])); ?></div>
            <div class="post-date">Posted at: <?= htmlspecialchars($post['posted_at']); ?></div>
        </div>
        <?php } ?>
    <?php } else { ?>
        <p>No entries found in the guestbook.</p>
    <?php } ?> 
    
    <form action="/guestbook" method="post" class="post-form">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" required>

        <label for="email">Email (optional)</label>
        <input type="email" id="email" name="email" placeholder="name@example.com">

        <label for="message">Message</label>
        <textarea id="message" name="message" rows="4" required></textarea>

        <button type="submit" class="btn btn-primary">Submit</button>
    </form>
</body>
</html>