<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('core.connection'))->table('trips', function (Blueprint $table) {
            // NULL preserves the unknown reservation state of historical Trips.
            $table->string('reservation_state', 32)->nullable()->index();
            $table->string('requested_vehicle_option_id', 128)->nullable();
            // An unquoted request has no price. Keep existing precision and values.
            $table->decimal('base_fare', 10, 2)->nullable()->change();
            $table->decimal('total_amount', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve canonical requests and quoted amounts; use a reviewed forward migration.');
    }
};
