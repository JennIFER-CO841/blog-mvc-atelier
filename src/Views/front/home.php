<?php
$pagination ??= ['total' => 0, 'pages' => 1, 'page' => 1];
$search ??= '';
$categories ??= [];
$selectedCategory ??= null;
$articles ??= [];
?>
<section class="home-intro">
    <div class="shell intro-grid">
        <div>
            <p class="eyebrow">Notes et pratiques du développement</p>
            <h1>Le web, <span>en clair.</span></h1>
            <p class="intro-copy">PHP, données et sécurité : des articles pour comprendre ce qu’on construit, et pourquoi.</p>
        </div>
        <div class="intro-index" aria-hidden="true"><span>01</span><span>Apprendre</span><span>Construire</span></div>
    </div>
</section>
<section class="shell content-section" aria-labelledby="latest-heading">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Le carnet</p>
            <h2 id="latest-heading">Articles récents</h2>
        </div>
        <p class="result-count"><?= (int) $pagination['total'] ?> article<?= $pagination['total'] > 1 ? 's' : '' ?></p>
    </div>
    <form class="filter-bar" method="get" action="<?= e(url('/')) ?>">
        <label class="search-field"><span class="sr-only">Rechercher dans les articles</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Rechercher un sujet…"></label>
        <label class="filter-select"><span class="sr-only">Filtrer par catégorie</span>
            <select name="category">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button--dark" type="submit">Rechercher</button>
        <?php if ($search !== '' || $selectedCategory !== null): ?><a class="clear-filter" href="<?= e(url('/')) ?>">Effacer</a><?php endif; ?>
    </form>

    <?php if ($articles === []): ?>
        <div class="empty-state"><h3>Aucun article trouvé</h3><p>Essaie une autre recherche ou retire le filtre de catégorie.</p></div>
    <?php else: ?>
        <div class="article-grid">
            <?php foreach ($articles as $index => $article): ?>
                <article class="article-card">
                    <a class="article-card__media" href="<?= e(url('/article/' . rawurlencode($article['slug']))) ?>">
                        <?php if (!empty($article['cover_image'])): ?>
                            <img src="<?= e(asset($article['cover_image'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="article-card__placeholder" aria-hidden="true"><span><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span><i></i></span>
                        <?php endif; ?>
                    </a>
                    <div class="article-card__body">
                        <div class="article-meta">
                            <?php if (!empty($article['category_name'])): ?><a href="<?= e(url('/?category=' . (int) $article['category_id'])) ?>"><?= e($article['category_name']) ?></a><?php endif; ?>
                            <time datetime="<?= e($article['published_at']) ?>"><?= e(date('d/m/Y', strtotime($article['published_at']))) ?></time>
                        </div>
                        <h3><a href="<?= e(url('/article/' . rawurlencode($article['slug']))) ?>"><?= e($article['title']) ?></a></h3>
                        <p><?= e($article['excerpt'] ?: substr(strip_tags($article['content']), 0, 180)) ?></p>
                        <div class="article-card__foot"><span>Par <?= e($article['author_name'] ?: 'Équipe éditoriale') ?></span><a class="read-link" href="<?= e(url('/article/' . rawurlencode($article['slug']))) ?>" aria-label="Lire <?= e($article['title']) ?>">Lire <span aria-hidden="true">↗</span></a></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($pagination['pages'] > 1): ?>
            <nav class="pagination" aria-label="Pagination des articles">
                <?php for ($number = 1; $number <= $pagination['pages']; $number++): ?>
                    <?php $query = array_filter(['page' => $number, 'q' => $search, 'category' => $selectedCategory], static fn($value) => $value !== null && $value !== ''); ?>
                    <a class="page-link <?= $number === $pagination['page'] ? 'is-current' : '' ?>" href="<?= e(url('/?' . http_build_query($query))) ?>" <?= $number === $pagination['page'] ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
