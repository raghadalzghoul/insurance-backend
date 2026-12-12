<?php

namespace App\Exceptions;

use RuntimeException;

class YasminaException extends RuntimeException
{
    public static function unavailable(): self
    {
        return new self('The insurance service is unavailable right now. Please try again.', 503);
    }
}
