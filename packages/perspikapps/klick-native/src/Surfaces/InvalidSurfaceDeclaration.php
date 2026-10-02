<?php

namespace Perspikapps\KlickNative\Surfaces;

use InvalidArgumentException;
use Perspikapps\KlickNative\Contracts\MobileSurface;

class InvalidSurfaceDeclaration extends InvalidArgumentException
{
    public static function missingClass(string $module): self
    {
        return new self("Module [{$module}] declares surfaces.mobile without a \"class\".");
    }

    public static function unknownClass(string $module, string $class): self
    {
        return new self("Module [{$module}] declares mobile surface class [{$class}], which does not exist.");
    }

    public static function notASurface(string $module, string $class): self
    {
        return new self(sprintf('Module [%s] mobile surface [%s] must implement %s.', $module, $class, MobileSurface::class));
    }

    public static function duplicateId(string $id): self
    {
        return new self("Mobile surface id [{$id}] is declared more than once.");
    }
}
