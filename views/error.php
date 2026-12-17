<?php
$bare = !isset($_SESSION['user']);
?>
<?php if ($bare): ?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Помилка · Туристичне агентство</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
<main class="login-card">
<?php endif; ?>
    <h1>Помилка</h1>
    <div class="flash flash-error"><?= e($message) ?></div>
    <?php if ($bare): ?>
        <a class="btn btn-primary btn-block" href="<?= e(url('auth', 'login')) ?>">До сторінки входу</a>
    <?php else: ?>
        <a class="btn btn-secondary" href="index.php">На головну</a>
    <?php endif; ?>
<?php if ($bare): ?>
</main>
</body>
</html>
<?php endif; ?>