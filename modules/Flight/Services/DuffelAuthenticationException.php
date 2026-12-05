<?php

namespace Modules\Flight\Services;

use RuntimeException;

class DuffelAuthenticationException extends RuntimeException
{
    public function __construct(public readonly string $diagnostic)
    {
        parent::__construct(__('Flight search is temporarily unavailable. Please try again.'));
    }
}
