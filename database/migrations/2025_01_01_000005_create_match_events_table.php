<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->smallInteger('points');
            $table->string('note')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();

            $table->index(['match_id', 'undone_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_events');
    }
};
