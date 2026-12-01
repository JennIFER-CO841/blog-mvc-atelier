<?php
declare(strict_types=1);

namespace Blog\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(int $statusCode, string $message)
    {
        parent::__construct($message, $statusCode);
    }
}
