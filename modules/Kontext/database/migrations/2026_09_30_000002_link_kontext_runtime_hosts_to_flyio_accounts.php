<?php

use App\Models\Team;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

return new class extends Migration
{
    /**
     * Fly credentials move to laravel-flyio accounts: `fly` runtime hosts now
     * reference a FlyAccount instead of storing a token themselves.
     */
    public function up(): void
    {
        Schema::table('kontext_runtime_hosts', function (Blueprint $table) {
            $table->foreignId('fly_account_id')->nullable()->after('team_id')
                ->constrained(config('flyio.table_names.accounts', 'flyio_accounts'))
                ->nullOnDelete();
        });

        $this->moveCredentials();
    }

    /**
     * Create a FlyAccount for each `fly` host still holding a token, link it,
     * and strip the Fly keys from the host credentials.
     */
    public function moveCredentials(): void
    {
        DB::table('kontext_runtime_hosts')->where('driver', 'fly')->whereNull('fly_account_id')->orderBy('id')->get()->each(function ($host) {
            $credentials = $host->credentials ? (array) json_decode(decrypt($host->credentials, false) ?: '[]', true) : [];

            if (empty($credentials['api_token'])) {
                return;
            }

            // Without events: the Kontext observer would create a duplicate host.
            $account = FlyAccount::withoutEvents(fn () => FlyAccount::create([
                'owner_type' => $host->team_id ? (new Team)->getMorphClass() : null,
                'owner_id' => $host->team_id,
                'name' => $host->name,
                'org_slug' => $credentials['org_slug'] ?? 'personal',
                'api_token' => $credentials['api_token'],
                'region' => $host->region,
                'network' => $host->network,
                'is_active' => (bool) $host->is_active,
            ]));

            unset($credentials['api_token'], $credentials['org_slug']);

            DB::table('kontext_runtime_hosts')->where('id', $host->id)->update([
                'fly_account_id' => $account->id,
                'credentials' => encrypt(json_encode($credentials), false),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('kontext_runtime_hosts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fly_account_id');
        });
    }
};
