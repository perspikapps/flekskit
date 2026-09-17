<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the GitKlue repositories table.
 *
 * @description A repository a user has connected. The first repository a user
 *              connects is flagged `is_first_free`; every other one stays locked
 *              until `paid` is set by a Paddle purchase, unless the user holds
 *              the Pro tier which bypasses the slot limit entirely.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gitklue_repos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('owner');
            $table->string('name');
            $table->unsignedBigInteger('github_id')->nullable();
            $table->string('default_branch')->nullable();
            $table->boolean('is_private')->default(false);
            $table->boolean('is_first_free')->default(false);
            $table->boolean('paid')->default(false);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'owner', 'name']);
            $table->index(['user_id', 'is_first_free']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gitklue_repos');
    }
};
