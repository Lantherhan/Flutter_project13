<?php

namespace App\Services;

use RuntimeException;

class ReminderChannelException extends RuntimeException
{
    public function __construct(string $message, public bool $transient)
    {
        parent::__construct($message);
    }
}
