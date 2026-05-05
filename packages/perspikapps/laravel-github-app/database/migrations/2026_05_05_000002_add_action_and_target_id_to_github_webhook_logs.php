<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds structured fields to github_webhook_logs and removes the blocker feature.
 *
 * Changes:
 *   - Add `action`     : the webhook action (e.g. "created", "deleted", "published")
 *   - Add `target_id`  : value of X-Github-Hook-Installation-Target-Id header
 *   - Drop `is_blocked`: the per-repository event blocking feature has been removed;
 *                        all received webhooks are now unconditionally dispatched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('github-app.table_names.webhook_logs', 'github_webhook_logs');

        if (! Schema::hasTable($tableName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            if (! Schema::hasColumn($tableName, 'action')) {
                $table->string('action')->nullable()->after('event_type')
                    ->comment('Webhook action, e.g. created, deleted, published');
            }

            if (! Schema::hasColumn($tableName, 'target_id')) {
                $table->unsignedBigInteger('target_id')->nullable()->after('action')
                    ->comment('Value of X-Github-Hook-Installation-Target-Id');
                $table->index('target_id');
            }

            if (Schema::hasColumn($tableName, 'is_blocked')) {
                $table->dropColumn('is_blocked');
            }
        });
    }

    public function down(): void
    {
        $tableName = config('github-app.table_names.webhook_logs', 'github_webhook_logs');

        if (! Schema::hasTable($tableName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            if (Schema::hasColumn($tableName, 'action')) {
                $table->dropColumn('action');
            }

            if (Schema::hasColumn($tableName, 'target_id')) {
                $table->dropIndex('github_webhook_logs_target_id_index');
                $table->dropColumn('target_id');
            }

            if (! Schema::hasColumn($tableName, 'is_blocked')) {
                $table->boolean('is_blocked')->default(false);
            }
        });
    }
};
