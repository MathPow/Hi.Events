<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La Licence Journaliere d'Athletisme Quebec: un superadmin l'autorise pour un compte, l'organisateur
 * l'active par evenement sanctionne. Chaque participant d'un billet recoit alors une licence
 * (attendee_day_licences), vendue par un produit de type LICENCE gere par le systeme.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('day_licence_allowed')->default(false);
        });

        Schema::table('event_settings', function (Blueprint $table) {
            $table->boolean('day_licence_enabled')->default(false);
        });

        DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS products_product_type_check');
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_product_type_check CHECK (product_type IN ('TICKET', 'GENERAL', 'LICENCE'))");

        Schema::create('attendee_day_licences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('attendee_id')->constrained('attendees')->cascadeOnDelete();
            $table->foreignId('product_price_id')->constrained('product_prices')->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('membership_status', 30);
            $table->string('membership_reference')->nullable();
            $table->boolean('is_under_free_age')->default(false);
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0);
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'category']);
            $table->index('order_id');
            $table->unique('attendee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendee_day_licences');

        DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS products_product_type_check');
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_product_type_check CHECK (product_type IN ('TICKET', 'GENERAL'))");

        Schema::table('event_settings', function (Blueprint $table) {
            $table->dropColumn('day_licence_enabled');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('day_licence_allowed');
        });
    }
};
