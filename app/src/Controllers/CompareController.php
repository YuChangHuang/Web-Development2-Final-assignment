<?php

namespace App\Controllers;

class CompareController extends BaseController
{
    public function index($vars = [])
    {
        require __DIR__ . '/../Views/compare.php';
    }
}
