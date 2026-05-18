<?php

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Class Architecture
 *
 * Represents an architecture in the SynoPkgHub module.
 */
class Architecture extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_architectures';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'code',
        'family',
        'patterns',
    ];

    /**
     * Get the builds associated with the architecture.
     *
     * @return BelongsToMany
     */
    public function builds()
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
