<?php

namespace App\Session;

use Illuminate\Session\DatabaseSessionHandler;

class CustomDatabaseSessionHandler extends DatabaseSessionHandler
{
    /**
     * Create a new session ID for PHP 8.5+ / 9.0 SessionHandlerInterface compatibility.
     */
    public function create_sid(): string
    {
        return '';
    }
}
