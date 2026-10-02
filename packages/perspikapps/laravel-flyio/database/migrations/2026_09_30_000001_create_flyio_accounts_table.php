<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fly.io accounts: an organisation plus an encrypted API token. The owner
     * is any model (a team, a user…); a null owner is a platform account.
     */
    public function up(): void
    {
        Schema::create(config('flyio.table_names.accounts', 'flyio_accounts'), function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('owner');
            $table->string('name');
            $table->string('org_slug');
            $table->text('api_token');
            $table->string('region', 16)->nullable();
            $table->string('network', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('flyio.table_names.accounts', 'flyio_accounts'));
    }
};
