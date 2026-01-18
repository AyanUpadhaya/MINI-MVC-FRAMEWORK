<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'PHP Mini MVC' ?></title>
    <link rel="stylesheet" href="<?= \Core\View::asset('css/style.css') ?>">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="<?= \Core\View::url('/') ?>" class="logo">PHP MVC</a>
            <ul class="nav-links">
                <li><a href="<?= \Core\View::url('/') ?>">Home</a></li>
                <li><a href="<?= \Core\View::url('/about') ?>">About</a></li>
                <li><a href="<?= \Core\View::url('/contact') ?>">Contact</a></li>
            </ul>
        </div>
    </nav>

    <main class="container">
        <?php if ($success = \Core\View::flash('success')): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if ($error = \Core\View::flash('error')): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> PHP Mini MVC Framework. All rights reserved.</p>
        </div>
    </footer>

    <script src="<?= \Core\View::asset('js/app.js') ?>"></script>
</body>
</html>
