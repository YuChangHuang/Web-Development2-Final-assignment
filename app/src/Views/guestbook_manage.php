<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guestbook Management</title>
    <link rel='stylesheet' href='/assets/css/main.css'>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            cursor: pointer;
            border-radius: 4px;
        }
        .delete-btn:hover {
            background-color: #c82333;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #007bff;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>Guestbook Management</h1>
    <a href="/guestbook" class="back-link">← Back to Guestbook</a>
    
    <?php if(!empty($posts)){ ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Message</th>
                    <th>Posted At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post){?>
                <tr>
                    <td><?= htmlspecialchars($post['id']); ?></td>
                    <td><?= htmlspecialchars($post['name']); ?></td>
                    <td><?= htmlspecialchars($post['email'] ?? ''); ?></td>
                    <td><?= nl2br(htmlspecialchars($post['message'])); ?></td>
                    <td><?= htmlspecialchars($post['posted_at']); ?></td>
                    <td>
                        <form action="/guestbook/delete" method="post" style="display: inline;">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($post['id']); ?>">
                            <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this post?');">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } else { ?>
        <p>No entries found in the guestbook.</p>
    <?php } ?>
</body>
</html>

