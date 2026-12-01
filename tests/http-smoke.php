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

use Blog\Models\ArticleModel;

function httpCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function httpRequest(string $baseUrl, string $path, string $cookieJar, string $method = 'GET', ?array $form = null): array
{
    $handle = curl_init(rtrim($baseUrl, '/') . $path);
    $headerLines = [];
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$headerLines): int {
            $headerLines[] = trim($header);
            return strlen($header);
        },
    ]);

    if ($method === 'POST') {
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($form ?? []),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
    }

    $body = curl_exec($handle);
    if ($body === false) {
        $message = curl_error($handle);
        curl_close($handle);
        throw new RuntimeException('HTTP request failed: ' . $message);
    }

    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);

    return ['status' => $status, 'body' => (string) $body, 'headers' => $headerLines];
}

function csrfToken(string $html): string
{
    if (!preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $matches)) {
        throw new RuntimeException('CSRF token was not found in the form.');
    }
    return $matches[1];
}

$baseUrl = getenv('BLOG_BASE_URL') ?: 'http://localhost/3AI01/APR3/ATELIER';
$email = getenv('TEST_ADMIN_EMAIL') ?: 'admin@blog.fr';
$password = getenv('TEST_ADMIN_PASSWORD') ?: 'Admin1234!';
$cookieJar = tempnam(sys_get_temp_dir(), 'blog-http-');
if ($cookieJar === false) {
    throw new RuntimeException('Could not create a temporary cookie jar.');
}

try {
    $home = httpRequest($baseUrl, '/', $cookieJar);
    httpCheck($home['status'] === 200 && str_contains($home['body'], 'Articles récents'), 'Public home page did not load.');

    $registerPage = httpRequest($baseUrl, '/register', $cookieJar);
    httpCheck($registerPage['status'] === 200 && str_contains($registerPage['body'], 'name="username"'), 'Registration form did not load.');

    $loginPage = httpRequest($baseUrl, '/login', $cookieJar);
    httpCheck($loginPage['status'] === 200, 'Login form did not load.');
    $loginToken = csrfToken($loginPage['body']);
    $invalidCsrf = httpRequest($baseUrl, '/login', $cookieJar, 'POST', ['email' => $email, 'password' => $password]);
    httpCheck($invalidCsrf['status'] === 403, 'Login POST without CSRF must be rejected with HTTP 403 (received ' . $invalidCsrf['status'] . ').');

    $articleRows = (new ArticleModel())->publishedPage(1, 1, null, '')['items'];
    httpCheck($articleRows !== [], 'The database has no published article to test.');
    $slug = rawurlencode($articleRows[0]['slug']);
    $article = httpRequest($baseUrl, '/article/' . $slug, $cookieJar);
    httpCheck($article['status'] === 200 && str_contains($article['body'], 'id="comment-form"'), 'Article page or comment form did not load.');
    $invalidCommentCsrf = httpRequest($baseUrl, '/article/' . $slug . '/comment', $cookieJar, 'POST', ['content' => 'This must not be stored.']);
    httpCheck($invalidCommentCsrf['status'] === 403, 'Comment POST without CSRF must be rejected with HTTP 403.');

    $anonymousAdmin = httpRequest($baseUrl, '/admin', $cookieJar);
    httpCheck($anonymousAdmin['status'] === 303, 'Anonymous admin access must redirect to login.');

    $login = httpRequest($baseUrl, '/login', $cookieJar);
    $loginResponse = httpRequest($baseUrl, '/login', $cookieJar, 'POST', [
        '_csrf' => csrfToken($login['body']),
        'email' => $email,
        'password' => $password,
    ]);
    httpCheck($loginResponse['status'] === 303, 'Admin test account could not log in.');

    foreach (['/profile', '/admin', '/admin/articles', '/admin/articles/create', '/admin/categories', '/admin/comments', '/admin/users'] as $path) {
        $response = httpRequest($baseUrl, $path, $cookieJar);
        httpCheck($response['status'] === 200, 'Authenticated route failed: ' . $path);
    }

    $homeWithSession = httpRequest($baseUrl, '/', $cookieJar);
    $logout = httpRequest($baseUrl, '/logout', $cookieJar, 'POST', ['_csrf' => csrfToken($homeWithSession['body'])]);
    httpCheck($logout['status'] === 303, 'Logout did not redirect.');
    $profileAfterLogout = httpRequest($baseUrl, '/profile', $cookieJar);
    httpCheck($profileAfterLogout['status'] === 303, 'Profile remained accessible after logout.');

    echo "HTTP smoke test passed; no user, article, or comment data was created." . PHP_EOL;
} finally {
    if (is_file($cookieJar)) {
        unlink($cookieJar);
    }
}
