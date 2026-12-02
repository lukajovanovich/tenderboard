<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

/** @var string $content rendered page body (already safe HTML) */
/** @var string|null $title */

$success = Session::getFlash('success');
$error = Session::getFlash('error');
?>
<!doctype html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(isset($title) ? $title . ' | TenderBoard' : 'TenderBoard') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand bg-white border-bottom mb-4">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="/">TenderBoard</a>
        <ul class="navbar-nav ms-auto align-items-center">
            <li class="nav-item"><a class="nav-link" href="/">Tenderi</a></li>
            <?php if (Auth::check()): ?>
                <li class="nav-item"><a class="nav-link" href="/dashboard"><?= e(Auth::name()) ?></a></li>
                <li class="nav-item">
                    <form method="post" action="/logout" class="ms-2">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Odjava</button>
                    </form>
                </li>
            <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="/login">Prijava</a></li>
                <li class="nav-item"><a class="btn btn-sm btn-primary ms-2" href="/register">Registracija</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<main class="container">
    <?php if ($success !== null): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?= $content /* already rendered and escaped by the page template */ ?>
</main>

<footer class="container text-muted small py-4 mt-4 border-top">
    TenderBoard &middot; <?= date('Y') ?>
</footer>
</body>
</html>
