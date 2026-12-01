<?php
$content ??= '';
$user = \Blog\Core\Session::user();
$flashes = \Blog\Core\Session::consumeFlashes();
$documentTitle = $title ?? 'Carnet du Web';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f2f5f1">
    <title><?= e($documentTitle) ?><?= $documentTitle === 'Carnet du Web' ? '' : ' · Carnet du Web' ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <script defer src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body>
<header class="site-header">
    <div class="shell header-row">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="Carnet du Web, accueil">
            <span class="brand-mark">CW</span>
            <span>Carnet <em>du Web</em></span>
        </a>
        <nav class="site-nav" aria-label="Navigation principale">
            <a href="<?= e(url('/')) ?>">Articles</a>
            <?php if ($user !== null): ?>
                <a href="<?= e(url('/profile')) ?>">Mon profil</a>
                <?php if (in_array($user['role'], ['ADMIN', 'AUTHOR'], true)): ?>
                    <a href="<?= e(url('/admin')) ?>">Administration</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/logout')) ?>" class="nav-form">
                    <?= csrf_field() ?>
                    <button class="nav-button" type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>">Connexion</a>
                <a class="nav-join" href="<?= e(url('/register')) ?>">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
    <?php if ($flashes !== []): ?>
        <div class="shell flash-stack" aria-live="polite">
            <?php foreach ($flashes as $flash): ?>
                <p class="flash flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?= $content ?>
</main>
<footer class="site-footer">
    <div class="shell footer-row">
        <span>Carnet du Web</span>
        <span>Des idées claires pour construire le web.</span>
    </div>
</footer>
</body>
</html>
