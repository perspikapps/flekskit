<?php

namespace Modules\Kontext\Exceptions;

use RuntimeException;

/**
 * A tool handler failed. Reported to the model as an `isError` tool result
 * rather than a protocol error, so the model can react to it.
 */
class ToolExecutionException extends RuntimeException {}
