<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les équipes d'une course : un billet en équipe libre ou en relais, l'équipe que crée un
 * participant et que les autres rejoignent avec son lien, chacun avec son propre billet.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('team_type', 20)->nullable()->after('option_heading');
            $table->unsignedSmallInteger('team_size')->nullable()->after('team_type');
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('invite_code', 16)->unique();
            $table->foreignId('captain_attendee_id')->nullable()->constrained('attendees')->nullOnDelete();
            $table->timestamps();

            $table->index(['event_id', 'product_id']);
        });

        Schema::table('attendees', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->unsignedSmallInteger('team_leg')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
            $table->dropColumn('team_leg');
        });

        Schema::dropIfExists('teams');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['team_type', 'team_size']);
        });
    }
};
