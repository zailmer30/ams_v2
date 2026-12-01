<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;

class MissingPermissionException extends AuthorizationException
{
    public function __construct(public readonly string $permission)
    {
        parent::__construct("You don't have permission to view this page.");
    }
}
