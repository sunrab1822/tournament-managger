<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->string('format')->default('round_robin')->after('status');
        });

        Schema::table('matches', function (Blueprint $table) {
            // Kieséses versenyfa: a későbbi körök meccseihez még nincs csapat,
            // amíg a továbbjutók ki nem derülnek
            $table->foreignId('home_team_id')->nullable()->change();
            $table->foreignId('away_team_id')->nullable()->change();

            // A győztes ebbe a meccsbe jut tovább, ebbe a pozícióba (home/away)
            $table->foreignId('next_game_id')->nullable()->after('round')
                ->constrained('matches')->nullOnDelete();
            $table->string('next_slot', 10)->nullable()->after('next_game_id');
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('next_game_id');
            $table->dropColumn('next_slot');
            $table->foreignId('home_team_id')->nullable(false)->change();
            $table->foreignId('away_team_id')->nullable(false)->change();
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn('format');
        });
    }
};
