<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Class Architecture
 *
 * Represents an architecture in the SynoPkgHub module.
 */
class Architecture extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_architectures';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'code',
        'family',
    ];

    /**
     * Get the builds associated with the architecture.
     */
    public function builds(): BelongsToMany
    {
        return $this->belongsToMany(Build::class, 'synopkg_build_architecture', 'architecture_id', 'build_id');
    }

    /**
     * Find an architecture by code.
     */
    public static function findByCode(string $code, bool $syno = false): ?self
    {
        $fromSyno = ['88f6281' => '88f628x', '88f6282' => '88f628x'];
        if ($syno) {
            $code = $fromSyno[$code] ?? $code;
        }

        return self::where('code', $code)->first();
    }
}
