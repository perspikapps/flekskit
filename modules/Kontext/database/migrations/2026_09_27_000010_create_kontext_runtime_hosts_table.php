<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_runtime_hosts table: Docker daemons / Fly organisations containers are scheduled on.
     */
    public function up(): void
    {
        Schema::create('kontext_runtime_hosts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver');
            $table->string('endpoint')->nullable();
            $table->text('credentials')->nullable();
            $table->string('region')->nullable();
            $table->string('network')->nullable();
            $table->string('public_host')->nullable();
            $table->unsignedInteger('max_containers')->default(50);
            $table->boolean('is_builder')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_runtime_hosts');
    }
};
