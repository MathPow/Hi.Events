<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ce que la plateforme a encaisse en ligne pour cette licence. Une licence vendue a la porte, ajoutee
 * a la main ou reevaluee apres un transfert peut couter plus: l'organisateur doit alors la difference.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendee_day_licences', function (Blueprint $table) {
            $table->decimal('collected', 14, 2)->default(0);
        });

        DB::table('attendee_day_licences')->update(['collected' => DB::raw('amount + tax')]);
    }

    public function down(): void
    {
        Schema::table('attendee_day_licences', function (Blueprint $table) {
            $table->dropColumn('collected');
        });
    }
};
