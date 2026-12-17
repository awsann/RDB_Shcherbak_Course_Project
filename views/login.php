<?php
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вхід · Туристичне агентство</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
<main class="login-card">
    <h1>Туристичне агентство</h1>
    <p class="login-sub">Вхід до системи обліку турів</p>
    <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('auth', 'login')) ?>">
        <?= Csrf::field() ?>
        <label for="login">Логін</label>
        <input type="text" id="login" name="login" value="<?= e($name) ?>" maxlength="32"
               autocomplete="username" required autofocus>

        <label for="password">Пароль</label>
        <input type="password" id="password" name="password"
               autocomplete="current-password" required>

        <button type="submit" class="btn btn-primary btn-block">Увійти</button>
    </form>
</main>
</body>
</html>