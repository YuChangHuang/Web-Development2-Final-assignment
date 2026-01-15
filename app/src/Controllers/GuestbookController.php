<?php

namespace App\Controllers;

use App\Config;

class GuestbookController
{
    public function getAll(): void
    {
        try {
            $connectionString =
                'mysql:host=' . Config::DB_SERVER_NAME .
                ';dbname='    . Config::DB_NAME .
                ';charset=utf8mb4';

            $connection = new \PDO(
                $connectionString,
                Config::DB_USERNAME,
                Config::DB_PASSWORD
            );

            $connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $sql    = 'SELECT id, posted_at, name, email, message FROM posts ORDER BY posted_at DESC';
            $result = $connection->query($sql);
            $posts  = $result->fetchAll(\PDO::FETCH_ASSOC);

            require __DIR__ . '/../Views/guestbook.php';

        } catch (\PDOException $e) {
            die('Database Connection Failed: ' . $e->getMessage());
        }
    }

    public function create(): void
    {
        try {
            $name    = $_POST['name']    ?? '';
            $email   = $_POST['email']   ?? null;
            $message = $_POST['message'] ?? '';

            if (trim($name) === '' || trim($message) === '') {
                echo "Name and message are required.";
                return;
            }
            
            // Sanitize inputs to prevent XSS
            $name = htmlspecialchars($name);
            $message = htmlspecialchars($message);
            if ($email !== null) {
                $email = htmlspecialchars($email);
            }
            $connectionString =
                'mysql:host=' . Config::DB_SERVER_NAME .
                ';dbname='    . Config::DB_NAME .
                ';charset=utf8mb4';

            $connection = new \PDO(
                $connectionString,
                Config::DB_USERNAME,
                Config::DB_PASSWORD
            );

            $connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $sql = "INSERT INTO posts (posted_at, name, email, message)
                    VALUES (:posted_at, :name, :email, :message)";

            $statement = $connection->prepare($sql);

            $now = date('Y-m-d H:i:s');

            $statement->bindParam(':posted_at', $now);
            $statement->bindParam(':name',      $name);
            $statement->bindParam(':email',     $email);
            $statement->bindParam(':message',   $message);

            $statement->execute();

            header('Location: /guestbook');
            exit;
        } catch (\PDOException $e) {
            die('Insert failed: ' . $e->getMessage());
        }
    }

    public function manage(): void
    {
        try {
            $connectionString =
                'mysql:host=' . Config::DB_SERVER_NAME .
                ';dbname='    . Config::DB_NAME .
                ';charset=utf8mb4';

            $connection = new \PDO(
                $connectionString,
                Config::DB_USERNAME,
                Config::DB_PASSWORD
            );

            $connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $sql    = 'SELECT id, posted_at, name, email, message FROM posts ORDER BY posted_at DESC';
            $result = $connection->query($sql);
            $posts  = $result->fetchAll(\PDO::FETCH_ASSOC);

            require __DIR__ . '/../Views/guestbook_manage.php';

        } catch (\PDOException $e) {
            die('Database Connection Failed: ' . $e->getMessage());
        }
    }

    public function delete(): void
    {
        try {
            $id = $_POST['id'] ?? null;

            if ($id === null) {
                echo "Post ID is required.";
                return;
            }

            $connectionString =
                'mysql:host=' . Config::DB_SERVER_NAME .
                ';dbname='    . Config::DB_NAME .
                ';charset=utf8mb4';

            $connection = new \PDO(
                $connectionString,
                Config::DB_USERNAME,
                Config::DB_PASSWORD
            );

            $connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $sql = "DELETE FROM posts WHERE id = :id";
            $statement = $connection->prepare($sql);
            $statement->bindParam(':id', $id);
            $statement->execute();

            header('Location: /guestbook/manage');
            exit;
        } catch (\PDOException $e) {
            die('Delete failed: ' . $e->getMessage());
        }
    }
}
