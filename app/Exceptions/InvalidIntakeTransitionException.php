<?php

namespace App\Exceptions;

use App\Enums\IntakeStatus;
use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class InvalidIntakeTransitionException extends Exception implements ShouldntReport
{
    public function __construct(
        public readonly IntakeStatus $from,
        public readonly string $action,
    ) {
        parent::__construct("This intake cannot be {$action} while it is {$from->label()}.");
    }
}
