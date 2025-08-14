<?php

namespace Modules\Skedulr\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration pour la création de la table skedulr_tasks
 */
return new class extends Migration
{
    /**
     * Crée la table skedulr_tasks qui étend la table tasks
     */
    public function up(): void
    {
        Schema::create('skedulr_tasks', function (Blueprint $table) {
            $table->id();

            // Référence vers la task parent (pattern Parental)
            $table->foreignId('task_id')->constrained('tasks')->onDelete('cascade');

            // Informations de base
            $table->text('notes')->nullable();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('users');

            // Dates et planning
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->dateTime('min_start_date')->nullable();
            $table->dateTime('max_start_date')->nullable();
            $table->dateTime('min_end_date')->nullable();
            $table->dateTime('max_end_date')->nullable();
            $table->integer('estimated_duration_minutes')->nullable();

            // Dépendances et hiérarchie
            $table->foreignId('depends_on_task_id')->nullable()->constrained('skedulr_tasks')->onDelete('set null');

            // Métadonnées de tâche
            $table->string('task_type')->default('normal');
            $table->string('status')->default('pending');
            $table->string('priority')->default('normal');
            $table->string('category')->nullable();
            $table->json('tags')->nullable();
            $table->integer('progress_percentage')->default(0);
            $table->dateTime('completed_at')->nullable();

            // Récurrence et calendrier
            $table->json('recurrence_rules')->nullable();
            $table->dateTime('recurrence_end')->nullable();
            $table->string('ics_uid')->nullable()->unique();
            $table->dateTime('last_email_sent')->nullable();
            $table->json('email_participants')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index pour améliorer les performances
            $table->index(['status', 'progress_percentage']);
            $table->index(['start_date', 'end_date']);
            $table->index('priority');
            $table->index('owner_id');
            $table->index('assigned_to');
            $table->index('task_type');
        });
    }

    /**
     * Supprime la table skedulr_tasks
     */
    public function down(): void
    {
        Schema::dropIfExists('skedulr_tasks');
    }
};
