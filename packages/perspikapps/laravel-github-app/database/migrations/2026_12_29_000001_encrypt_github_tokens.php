<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Encrypts the GitHub tokens that were stored in plain text. The models now
 * cast these columns as `encrypted` and cannot read plain values.
 */
return new class extends Migration
{
    private const COLUMNS = ['access_token', 'refresh_token'];

    public function up(): void
    {
        $this->rewrite(fn (string $value): string => $this->decrypt($value) === null ? Crypt::encryptString($value) : $value);
    }

    public function down(): void
    {
        $this->rewrite(fn (string $value): string => $this->decrypt($value) ?? $value);
    }

    private function rewrite(callable $convert): void
    {
        $tables = [
            config('github-app.table_names.targets', 'github_targets'),
            config('github-app.table_names.installations', 'github_installations'),
        ];

        foreach ($tables as $table) {
            DB::table($table)->select(['id', ...self::COLUMNS])->chunkById(200, function ($rows) use ($table, $convert) {
                foreach ($rows as $row) {
                    $tokens = array_filter([
                        'access_token' => $row->access_token,
                        'refresh_token' => $row->refresh_token,
                    ]);

                    if ($tokens) {
                        DB::table($table)->where('id', $row->id)->update(array_map($convert, $tokens));
                    }
                }
            });
        }
    }

    private function decrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
};
