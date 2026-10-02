<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Database\Eloquent\Model;
use Perspikapps\KlickNative\Models\EnrollmentCode;
use Perspikapps\KlickNative\Support\IssuedEnrollmentCode;

/**
 * Issue a single-use code pairing a phone to a subject (e.g. a driver
 * without an email account). Only its HMAC is stored.
 */
class IssueEnrollmentCode
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * @param  list<string>  $abilities  Sanctum abilities the paired device gets
     */
    public function handle(Model $subject, array $abilities, ?int $teamId = null, ?int $createdBy = null, ?int $ttlHours = null): IssuedEnrollmentCode
    {
        $code = $this->generate((int) config('klick-native.enrollment.length', 10));

        $model = EnrollmentCode::create([
            'team_id' => $teamId,
            'code_hash' => EnrollmentCode::hashCode($code),
            'code_hint' => substr($code, -4),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'abilities' => array_values($abilities),
            'expires_at' => now()->addHours($ttlHours ?? (int) config('klick-native.enrollment.ttl_hours', 24)),
            'created_by' => $createdBy,
        ]);

        return new IssuedEnrollmentCode($model, $code);
    }

    /**
     * Crockford base32 code from a CSPRNG (5 bits per character).
     */
    protected function generate(int $length): string
    {
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, 31)];
        }

        return $code;
    }
}
