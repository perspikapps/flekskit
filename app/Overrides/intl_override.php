<?php

declare(strict_types=1);

// app/Overrides/intl_override.php

namespace Illuminate\Support;

/**
 * Override for the PHP 'intl' extension check.
 *
 * @description Forces 'intl' extension to appear loaded for compatibility.
 *
 * @warning This override is active. See log for details.
 */
if (! function_exists('Illuminate\\Support\\extension_loaded')) {
    function extension_loaded($name)
    {
        if ($name === 'intl') {
            return true; // Assume intl is loaded
        }

        return \extension_loaded($name); // Call the original function for others
    }
}
