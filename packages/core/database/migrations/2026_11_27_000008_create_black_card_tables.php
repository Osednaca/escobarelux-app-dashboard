<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('core.connection'));
        $schema->create('black_card_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedSmallInteger('trips_total');
            $table->timestamps();
        });
        $schema->create('black_card_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('plan_id')->constrained('black_card_plans')->restrictOnDelete();
            $table->string('plan_name', 100);
            $table->unsignedSmallInteger('trips_total');
            $table->string('member_number', 32)->unique();
            $table->date('member_since');
            $table->string('status', 16);
            // Null on closure; the unique index allows one open allocation per customer.
            $table->unsignedBigInteger('active_customer_id')->nullable()->unique();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'id']);
        });
        $schema->create('black_card_trip_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('black_card_assignments')->restrictOnDelete();
            // Dispatch can remove a trip after settlement. Retain its original ID for audit and replay.
            $table->unsignedBigInteger('trip_id')->unique();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve Black Card assignments and trip usage; use a reviewed forward migration.');
    }
};
