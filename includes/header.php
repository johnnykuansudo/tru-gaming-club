<?php
// Shared page header. Set $pageTitle before including this file.
$user = current_user();
$flash = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'TRU Gaming Club') ?> | TRU Gaming Club</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">TRU Gaming Club</a>
        <?php if ($user !== null): ?>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <a class="link-light" href="events.php">Events</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="link-light" href="members.php">Members</a>
                    <a class="link-light" href="admin.php">Admin</a>
                <?php endif; ?>
                <span class="text-light">
                    <?= e($user['username']) ?>
                    <span class="badge bg-secondary"><?= e($user['role']) ?></span>
                </span>
                <form method="post" action="logout.php" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-light btn-sm text-nowrap">Log out</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
<?php if ($flash !== null): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
