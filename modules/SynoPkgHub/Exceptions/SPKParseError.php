<?php

namespace Modules\SynoPkgHub\Exceptions;

use Exception;
use Illuminate\Support\Facades\Log;

class SPKParseError extends Exception
{
    /**
     * SPKParseError constructor.
     *
     * @param  string  $message
     */
    public function __construct($message)
    {
        parent::__construct($message);
        Log::error('SPKParseError: '.$message);
    }
}
