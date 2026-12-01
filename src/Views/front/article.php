<?php
$article ??= [
    'title' => '',
    'slug' => '',
    'published_at' => date('Y-m-d H:i:s'),
    'author_name' => '',
    'category_name' => null,
    'excerpt' => '',
    'cover_image' => null,
    'content' => '',
];
$comments ??= [];
$user ??= current_user();
?>
<article class="shell article-page">
    <a class="back-link" href="<?= e(url('/')) ?>">← Tous les articles</a>
    <header class="article-header">
        <div class="article-meta">
            <?php if (!empty($article['category_name'])): ?><span><?= e($article['category_name']) ?></span><?php endif; ?>
            <time datetime="<?= e($article['published_at']) ?>"><?= e(date('d/m/Y', strtotime($article['published_at']))) ?></time>
            <span>Par <?= e($article['author_name'] ?: 'Équipe éditoriale') ?></span>
        </div>
        <h1><?= e($article['title']) ?></h1>
        <?php if (!empty($article['excerpt'])): ?><p class="article-lead"><?= e($article['excerpt']) ?></p><?php endif; ?>
    </header>
    <?php if (!empty($article['cover_image'])): ?>
        <figure class="article-cover"><img src="<?= e(asset($article['cover_image'])) ?>" alt="Illustration de l’article <?= e($article['title']) ?>"></figure>
    <?php endif; ?>
    <div class="article-content"><?= \Blog\Core\MarkdownRenderer::toHtml((string) $article['content']) ?></div>
</article>
<section class="shell comments-section" id="comments">
    <div class="comments-heading"><div><p class="eyebrow">La conversation</p><h2>Commentaires <span><?= count($comments) ?></span></h2></div></div>
    <?php if ($comments !== []): ?>
        <div class="comment-list">
            <?php foreach ($comments as $comment): ?>
                <article class="comment-item"><div class="comment-byline"><strong><?= e($comment['author_name']) ?></strong><time datetime="<?= e($comment['created_at']) ?>"><?= e(date('d/m/Y à H:i', strtotime($comment['created_at']))) ?></time></div><p><?= nl2br(e($comment['content'])) ?></p></article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted-copy">Aucun commentaire pour le moment.</p>
    <?php endif; ?>
    <form class="comment-form" id="comment-form" method="post" action="<?= e(url('/article/' . rawurlencode($article['slug']) . '/comment')) ?>">
        <?= csrf_field() ?>
        <h3>Ajouter un commentaire</h3>
        <?php if ($user === null): ?>
            <div class="form-row"><label>Nom<input name="author_name" maxlength="100" required autocomplete="name"></label><label>E-mail<input type="email" name="author_email" maxlength="254" required autocomplete="email"></label></div>
        <?php else: ?>
            <p class="muted-copy">Commentaire publié sous le nom de <strong><?= e($user['username']) ?></strong>.</p>
        <?php endif; ?>
        <label>Commentaire<textarea name="content" rows="5" minlength="2" maxlength="5000" required></textarea></label>
        <div class="form-submit-row"><p>Les commentaires sont publiés après modération.</p><button class="button button--dark" type="submit">Envoyer</button></div>
    </form>
</section>
