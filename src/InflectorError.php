<?php

declare(strict_types=1);

namespace Wispr\Inflector;

use RuntimeException;

final class InflectorError extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly string $fix = '',
    ) {
        parent::__construct($message);
    }
}
