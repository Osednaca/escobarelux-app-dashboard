<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('core.connection'))->create('mobile_vehicle_options', function (Blueprint $table) {
            $table->string('id', 128)->primary();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->text('image_url')->nullable();
            $table->unsignedInteger('passenger_capacity')->nullable();
            $table->unsignedInteger('carry_on_capacity')->nullable();
            $table->unsignedInteger('checked_luggage_capacity')->nullable();
            $table->boolean('available')->default(false);
            $table->boolean('published')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve the Core catalog; use a reviewed forward migration.');
    }
};
