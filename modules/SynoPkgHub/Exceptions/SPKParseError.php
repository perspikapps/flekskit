<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Exceptions;

use Exception;
use Illuminate\Support\Facades\Log;

class SPKParseError extends Exception
{
    /**
     * SPKParseError constructor.
     */
    public function __construct(string $message)
    {
        parent::__construct($message);
        Log::error('SPKParseError: '.$message);
    }
}
