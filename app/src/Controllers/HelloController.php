<?php

namespace App\Controllers;

class HelloController
{
    public function greet($params) {
        $name = htmlspecialchars($params['name']);
        echo "Hi, $name!";
    }
}
