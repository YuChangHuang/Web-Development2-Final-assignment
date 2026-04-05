<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? htmlspecialchars($title, ENT_QUOTES, 'UTF-8') : 'Ride Lab'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid px-3 py-2">
            <a class="navbar-brand" href="/">
                <strong>Ride Lab</strong>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/">Home</a>
                    </li>
                    <?php if (\App\Framework\Session::isAuthenticated()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/body-measurements">Body Measurements</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/my-bikes">My Bikes</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/compare">Compare Bikes</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/ranking">Bike Rankings</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/tyre-pressure">Tyre Pressure</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (\App\Framework\Session::isAuthenticated()): ?>
                        <li class="nav-item d-flex align-items-center">
                            <span class="navbar-text me-3 text-white">
                                Welcome, <strong><?php echo htmlspecialchars(\App\Framework\Session::getUsername() ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/logout">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/login">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light ms-2" href="/register">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-3">
        <?php
        $error = \App\Framework\Session::getFlash('error');
        $success = \App\Framework\Session::getFlash('success');
        if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <main>