<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Blog\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use Blog\Core\MarkdownRenderer;

function checkMarkdown(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$formatted = MarkdownRenderer::toHtml("# Titre\n\nTexte **important**.\n\n- Premier\n- Second\n\n[Documentation](https://example.test)");
checkMarkdown(str_contains($formatted, '<h1>Titre</h1>'), 'Markdown headings must be rendered.');
checkMarkdown(str_contains($formatted, '<strong>important</strong>'), 'Markdown emphasis must be rendered.');
checkMarkdown(str_contains($formatted, '<ul>') && str_contains($formatted, '<li>Premier</li>'), 'Markdown lists must be rendered.');
checkMarkdown(str_contains($formatted, 'href="https://example.test"'), 'Safe HTTPS links must be rendered.');

$unsafe = MarkdownRenderer::toHtml("<script>alert(1)</script>\n\n[x](javascript:alert(1))");
checkMarkdown(!str_contains($unsafe, '<script>'), 'Raw HTML must be escaped.');
checkMarkdown(!str_contains($unsafe, 'href="javascript:'), 'Unsafe link schemes must not be rendered as links.');

$plainText = MarkdownRenderer::toPlainText("# Titre\n\n**Texte important**");
checkMarkdown($plainText === 'Titre Texte important', 'Generated excerpts must not contain Markdown syntax.');

require dirname(__DIR__) . '/src/Core/helpers.php';
define('APP_BASE_PATH', '');
$article = [
    'title' => 'Article de test',
    'slug' => 'article-de-test',
    'published_at' => date('Y-m-d H:i:s'),
    'author_name' => 'Auteur test',
    'category_name' => 'Tests',
    'excerpt' => '',
    'cover_image' => null,
    'content' => "## Section\n\nTexte **mis en valeur**.\n\n<script>alert(1)</script>",
];
$comments = [];
$user = null;
ob_start();
require dirname(__DIR__) . '/src/Views/front/article.php';
$articleHtml = (string) ob_get_clean();
checkMarkdown(str_contains($articleHtml, '<h2>Section</h2>'), 'The article view must render Markdown headings.');
checkMarkdown(str_contains($articleHtml, '<strong>mis en valeur</strong>'), 'The article view must render Markdown emphasis.');
checkMarkdown(!str_contains($articleHtml, '<script>'), 'The article view must not output raw HTML.');

echo "Markdown smoke test passed; article view formatting and unsafe HTML/links are handled safely." . PHP_EOL;
