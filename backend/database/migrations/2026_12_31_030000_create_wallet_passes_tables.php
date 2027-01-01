<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tickets kept in a phone's wallet, and the iPhones to tell when one changes: the pass follows
 * the event (time, place, photo) without being added again.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallet_passes', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20);
            $table->string('serial_number', 100);
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('attendee_id')->constrained('attendees')->cascadeOnDelete();
            $table->string('fingerprint', 64);
            $table->timestamp('content_updated_at');
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->unique(['platform', 'serial_number']);
            $table->index('event_id');
            $table->index('checked_at');
        });

        Schema::create('wallet_pass_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_pass_id')->constrained('wallet_passes')->cascadeOnDelete();
            $table->string('device_library_identifier', 255);
            $table->string('push_token', 255);
            $table->timestamps();

            $table->unique(['wallet_pass_id', 'device_library_identifier']);
            $table->index('device_library_identifier');
            $table->index('push_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_pass_devices');
        Schema::dropIfExists('wallet_passes');
    }
};
