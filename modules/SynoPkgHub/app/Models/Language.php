<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Language
 *
 * Represents a language in the SynoPkgHub module.
 */
class Language extends Model
{
    /**
     * The table associated with the model.
     */
    protected string $table = 'synopkg_languages';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'code',
        'description',
    ];

    /**
     * Find a language by code.
     */
    public static function findByCode(string $code): ?self
    {
        return self::where('code', $code)->first();
    }
}
