<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tenantModel = config('github-app.tenant_model', Team::class);
        $tenantTable = class_exists($tenantModel)
            ? (new $tenantModel)->getTable()
            : 'teams';

        $userModel = config('auth.providers.users.model', User::class);
        $userTable = class_exists($userModel)
            ? (new $userModel)->getTable()
            : 'users';

        Schema::create(config('github-app.table_names.installs', 'github_app_installs'), function (Blueprint $table) use ($tenantTable, $userTable) {
            $table->id();
            $table->foreignId('app_id')->constrained(config('github-app.table_names.apps', 'github_apps'))->onDelete('cascade');
            $table->foreignId('tenant_id')->nullable()->constrained($tenantTable)->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained($userTable)->nullOnDelete();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->string('target_type')->nullable()->comment('Can be user or organization');
            $table->string('target_id')->nullable()->comment('GitHub ID of the user or organization');
            $table->json('metadata')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('uninstalled_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['tenant_id', 'status'], 'tenant_status_index');
            $table->index(['app_id', 'tenant_id'], 'app_tenant_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.installs', 'github_app_installs'));
    }
};
