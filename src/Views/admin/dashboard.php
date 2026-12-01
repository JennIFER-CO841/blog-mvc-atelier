<?php
$stats ??= ['articles' => 0, 'comments' => 0, 'pendingComments' => 0, 'users' => 0, 'categories' => 0];
$pending ??= [];
$dashboardUser = current_user() ?? ['role' => 'USER'];
?>
<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div><p class="mb-2 text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Vue d’ensemble</p><h1 class="font-display text-3xl text-slate-950 sm:text-4xl">Tableau de bord</h1></div>
    <a class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800" href="<?= e(url('/admin/articles/create')) ?>">+ Nouvel article</a>
</div>
<div class="mb-10 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
    <?php foreach ([['Articles', $stats['articles'], '/admin/articles'], ['Commentaires', $stats['comments'], '/admin/comments'], ['À modérer', $stats['pendingComments'], '/admin/comments?status=PENDING'], ['Membres', $stats['users'], '/admin/users'], ['Catégories', $stats['categories'], '/admin/categories']] as [$label, $value, $path]): ?>
        <?php $canOpen = $path !== '/admin/users' || $dashboardUser['role'] === 'ADMIN'; ?>
        <?php if ($canOpen): ?><a class="admin-stat-card group" href="<?= e(url($path)) ?>"><?php else: ?><div class="admin-stat-card"><?php endif; ?>
            <section class="flex h-full flex-col gap-3"><span class="text-sm font-medium text-slate-500 <?= $canOpen ? 'group-hover:text-emerald-800' : '' ?>"><?= e($label) ?></span><strong class="font-display text-4xl font-normal text-slate-950"><?= (int) $value ?></strong></section>
        <?php if ($canOpen): ?></a><?php else: ?></div><?php endif; ?>
    <?php endforeach; ?>
</div>
<div class="mb-4 flex flex-wrap items-end justify-between gap-3"><div><p class="mb-1 text-xs font-bold uppercase tracking-[0.16em] text-slate-400">À traiter</p><h2 class="font-display text-2xl text-slate-950">Commentaires à modérer</h2></div><a class="text-sm font-semibold text-emerald-800 hover:text-emerald-950" href="<?= e(url('/admin/comments?status=PENDING')) ?>">Tout afficher <span aria-hidden="true">→</span></a></div>
<?php if ($pending === []): ?>
    <p class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-8 text-sm text-slate-500">Aucun commentaire en attente.</p>
<?php else: ?>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm"><table class="admin-table min-w-[680px]"><thead><tr><th>Auteur</th><th>Article</th><th>Commentaire</th><th>Actions</th></tr></thead><tbody>
    <?php foreach (array_slice($pending, 0, 8) as $comment): ?>
        <tr><td class="font-semibold text-slate-800"><?= e($comment['author_name']) ?></td><td><?= e($comment['article_title']) ?></td><td class="max-w-sm text-slate-600"><?= e(substr($comment['content'], 0, 140)) ?></td><td><div class="flex gap-2">
            <?php foreach (['APPROVED' => 'Valider', 'REJECTED' => 'Rejeter'] as $status => $label): ?><form method="post" action="<?= e(url('/admin/comments/' . (int) $comment['id'] . '/moderate')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($status) ?>"><button class="rounded-md px-3 py-1.5 text-xs font-semibold transition <?= $status === 'APPROVED' ? 'bg-emerald-700 text-white hover:bg-emerald-800' : 'border border-slate-300 text-slate-700 hover:bg-slate-100' ?>" type="submit"><?= e($label) ?></button></form><?php endforeach; ?>
        </div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
