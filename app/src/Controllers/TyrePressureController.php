<?php

namespace App\Controllers;

use App\Framework\Session;

class TyrePressureController extends BaseController
{
    public function index($vars = [])
    {
        $this->requireAuth();
        require __DIR__ . '/../Views/tyre_pressure.php';
    }
}
