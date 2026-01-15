<?php

namespace App\Controllers;

use App\Framework\Session;

class HomeController extends BaseController
{
    public function home($vars = [])
    {
        require __DIR__ . '/../Views/home.php';
    }
}
