<?php

namespace App\Controllers;

use App\Framework\Session;

class RankingController extends BaseController
{
    public function index($vars = [])
    {
        $this->requireAuth();
        require __DIR__ . '/../Views/ranking.php';
    }
}
