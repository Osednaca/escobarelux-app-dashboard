<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('core.connection'))->table('trips', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->index()->constrained('customers')->nullOnDelete();
            $table->string('client_email')->nullable();
            // UTC instants; legacy Los Angeles date/time snapshots remain unchanged.
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->dateTime('ended_at')->nullable();
            $table->string('moovs_reservation_id')->nullable()->index();
            $table->string('moovs_status')->nullable();
            $table->dateTime('moovs_synced_at')->nullable();
            $table->string('external_reference')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->index('created_via');
            $table->index('current_status');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Trip rollback is disabled: preserve Core history and use a reviewed forward change.');
    }
};
