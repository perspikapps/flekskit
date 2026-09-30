<?php

namespace Perspikapps\KlickNative\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Perspikapps\KlickNative\Database\Factories\EnrollmentCodeFactory;

/**
 * Single-use pairing code. Only an HMAC of the code is stored: the plain
 * code exists once, in the response of IssueEnrollmentCode.
 *
 * @property int $id
 * @property int|null $team_id
 * @property string $code_hash
 * @property string $code_hint
 * @property string $subject_type
 * @property int $subject_id
 * @property list<string> $abilities
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property int|null $device_id
 * @property int|null $created_by
 * @property Carbon|null $revoked_at
 */
class EnrollmentCode extends Model
{
    use HasFactory;

    protected $table = 'klick_native_enrollment_codes';

    protected $fillable = [
        'team_id', 'code_hash', 'code_hint', 'subject_type', 'subject_id', 'abilities', 'expires_at', 'used_at',
        'device_id', 'created_by', 'revoked_at',
    ];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): EnrollmentCodeFactory
    {
        return EnrollmentCodeFactory::new();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(NativeDevice::class, 'device_id');
    }

    /**
     * Whether the code can still be redeemed.
     */
    public function isRedeemable(): bool
    {
        return $this->used_at === null && $this->revoked_at === null && $this->expires_at->isFuture();
    }

    /**
     * Canonical form of a code as typed or scanned: uppercase Crockford
     * base32 without separators (I/L → 1, O → 0).
     */
    public static function normalize(string $code): string
    {
        return strtr(preg_replace('/[^0-9A-Z]/', '', strtoupper($code)) ?? '', ['I' => '1', 'L' => '1', 'O' => '0', 'U' => 'V']);
    }

    /**
     * Storage hash of a code (keyed with the application key).
     */
    public static function hashCode(string $code): string
    {
        return hash_hmac('sha256', static::normalize($code), (string) config('app.key'));
    }
}
