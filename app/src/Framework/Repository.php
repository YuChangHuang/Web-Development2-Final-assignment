<?php

namespace App\Framework;

use App\Config;
use PDO;

class Repository
{
    protected PDO $connection;

    public function __construct()
    {
        $connectionString = 'mysql:host=' . Config::dbHost() . ';dbname=' . Config::dbName() . ';charset=utf8mb4';

        $this->connection = new PDO(
            $connectionString,
            Config::dbUser(),
            Config::dbPassword()
        );

        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    protected function getConnection(): PDO
    {
        return $this->connection;
    }
}

