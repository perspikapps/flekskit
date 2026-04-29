<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableName = config('github-app.table_names.installs', 'github_app_installs');

        if (! Schema::hasTable($tableName)) {
            return;
        }

        $tenantModel = config('github-app.tenant_model', Team::class);
        $tenantTable = class_exists($tenantModel)
            ? (new $tenantModel())->getTable()
            : 'teams';

        $userModel = config('auth.providers.users.model', User::class);
        $userTable = class_exists($userModel)
            ? (new $userModel())->getTable()
            : 'users';

        Schema::table($tableName, static function (Blueprint $table) use ($tableName): void {
            if (! Schema::hasColumn($tableName, 'tenant_id')) {
                $table->unsignedBigInteger('tenant_id')->nullable()->after('app_id')->index();
            }

            if (! Schema::hasColumn($tableName, 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('tenant_id')->index();
            }
        });

        if (Schema::hasTable($tenantTable) && Schema::hasColumn($tableName, 'tenant_id')) {
            try {
                Schema::table($tableName, static function (Blueprint $table) use ($tenantTable): void {
                    $table->foreign('tenant_id')->references('id')->on($tenantTable)->nullOnDelete();
                });
            } catch (Throwable $e) {
            }
        }

        if (Schema::hasTable($userTable) && Schema::hasColumn($tableName, 'user_id')) {
            try {
                Schema::table($tableName, static function (Blueprint $table) use ($userTable): void {
                    $table->foreign('user_id')->references('id')->on($userTable)->nullOnDelete();
                });
            } catch (Throwable $e) {
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableName = config('github-app.table_names.installs', 'github_app_installs');

        if (! Schema::hasTable($tableName)) {
            return;
        }

        if (Schema::hasColumn($tableName, 'tenant_id')) {
            try {
                Schema::table($tableName, static function (Blueprint $table): void {
                    $table->dropForeign(['tenant_id']);
                });
            } catch (Throwable $e) {
            }
        }

        if (Schema::hasColumn($tableName, 'user_id')) {
            try {
                Schema::table($tableName, static function (Blueprint $table): void {
                    $table->dropForeign(['user_id']);
                });
            } catch (Throwable $e) {
            }
        }
    }
};
