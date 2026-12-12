<?php

namespace App\Exceptions;

use App\Enums\ApiCode;
use RuntimeException;

class ResourceInUseException extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? ApiCode::RESOURCE_IN_USE->message());
    }
}
