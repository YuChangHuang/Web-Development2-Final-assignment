<?php

namespace App\Controllers;

use App\Services\IUserService;
use App\Services\UserService;
use App\Framework\Session;

class AuthController extends BaseController
{
    private IUserService $userService;

    public function __construct()
    {
        $this->userService = new UserService();
    }

    public function login($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                require __DIR__ . '/../Views/auth/login.php';
                return;
            }

            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            $user = $this->userService->login($username, $password);
            if ($user) {
                Session::setUser($user->id, $user->username);
                Session::flash('success', 'Welcome back, ' . $this->escape($user->username) . '!');
                header('Location: /');
                exit;
            } else {
                Session::flash('error', 'Invalid username or password');
            }
        }

        require __DIR__ . '/../Views/auth/login.php';
    }

    public function register($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                require __DIR__ . '/../Views/auth/register.php';
                return;
            }

            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (empty($username) || empty($email) || empty($password)) {
                Session::flash('error', 'All fields are required');
                require __DIR__ . '/../Views/auth/register.php';
                return;
            }

            if ($password !== $confirmPassword) {
                Session::flash('error', 'Passwords do not match');
                require __DIR__ . '/../Views/auth/register.php';
                return;
            }

            if (strlen($password) < 6) {
                Session::flash('error', 'Password must be at least 6 characters');
                require __DIR__ . '/../Views/auth/register.php';
                return;
            }

            $user = $this->userService->register($username, $email, $password);
            if ($user) {
                Session::setUser($user->id, $user->username);
                Session::flash('success', 'Registration successful! Welcome to Ride Lab!');
                header('Location: /');
                exit;
            } else {
                Session::flash('error', 'Username or email already exists');
            }
        }

        require __DIR__ . '/../Views/auth/register.php';
    }

    public function logout($vars = [])
    {
        Session::logout();
        Session::flash('success', 'You have been logged out');
        header('Location: /');
        exit;
    }
}
