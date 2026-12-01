<?php
$content ??= '';
$user = \Blog\Core\Session::user();
$flashes = \Blog\Core\Session::consumeFlashes();
$adminCssVersion = filemtime(dirname(__DIR__, 3) . '/public/assets/css/admin.css');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Administration') ?> · Carnet du Web</title>
    <link rel="stylesheet" href="<?= e(asset('css/admin.css?v=' . $adminCssVersion)) ?>">
    <script defer src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
<header class="sticky top-0 z-30 border-b border-slate-200 bg-slate-950 text-white shadow-sm">
    <div class="mx-auto flex min-h-16 max-w-screen-2xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
        <a class="flex items-center gap-3 font-semibold tracking-wide text-white" href="<?= e(url('/admin')) ?>">
            <span class="grid size-9 place-items-center rounded-lg bg-emerald-400 text-sm font-black text-slate-950">CW</span>
            <span>Carnet du Web <span class="font-normal text-slate-400">/ Admin</span></span>
        </a>
        <div class="flex items-center gap-2 sm:gap-4">
            <span class="hidden text-sm text-slate-300 sm:inline"><?= e($user['username'] ?? '') ?> <span class="text-slate-500">·</span> <?= e($user['role'] ?? '') ?></span>
            <a class="rounded-lg border border-slate-600 px-3 py-2 text-sm font-medium text-slate-100 transition hover:border-emerald-300 hover:text-emerald-200" href="<?= e(url('/')) ?>">Voir le site</a>
            <form method="post" action="<?= e(url('/logout')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-slate-900 transition hover:bg-emerald-100" type="submit">Déconnexion</button>
            </form>
        </div>
    </div>
</header>
<div class="mx-auto max-w-screen-2xl lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
    <aside class="border-b border-slate-200 bg-white px-4 py-4 lg:min-h-[calc(100vh-4rem)] lg:border-b-0 lg:border-r lg:px-5 lg:py-7">
        <p class="mb-3 hidden px-3 text-xs font-bold uppercase tracking-widest text-slate-400 lg:block">Espace de travail</p>
        <nav class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:flex lg:flex-col" aria-label="Administration">
                <a class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800" href="<?= e(url('/admin')) ?>">Tableau de bord</a>
                <a class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800" href="<?= e(url('/admin/articles')) ?>">Articles</a>
                <a class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800" href="<?= e(url('/admin/categories')) ?>">Catégories</a>
                <a class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800" href="<?= e(url('/admin/comments')) ?>">Commentaires</a>
                <?php if (($user['role'] ?? '') === 'ADMIN'): ?>
                    <a class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800" href="<?= e(url('/admin/users')) ?>">Utilisateurs</a>
                <?php endif; ?>
        </nav>
    </aside>
    <main class="min-w-0 px-4 py-6 sm:px-6 lg:px-8 lg:py-9">
            <?php if ($flashes !== []): ?>
                <div class="mb-6 space-y-3" aria-live="polite">
                    <?php foreach ($flashes as $flash): ?>
                        <div class="rounded-lg border px-4 py-3 text-sm font-medium <?= $flash['type'] === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' ?>" role="status"><?= e($flash['message']) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?= $content ?>
    </main>
</div>
</body>
</html>
