<?php

namespace App\Repositories;

use App\Framework\Repository;

class HealthRepository extends Repository
{
    /** True when the database answers and has the catalogue. */
    public function ok(): bool
    {
        return (int) $this->getConnection()->query('SELECT COUNT(*) FROM bikes')->fetchColumn() > 0;
    }
}
