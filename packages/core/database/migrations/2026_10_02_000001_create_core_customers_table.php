<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('core.connection'))->create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('moovs_customer_id')->nullable()->index();
            $table->string('stripe_customer_id')->nullable()->index();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('normalized_email')->nullable()->index();
            $table->string('normalized_phone', 16)->nullable()->index();
            $table->string('preferred_language', 10)->default('en');
            $table->date('birthday')->nullable();
            $table->string('source', 20)->nullable();
            $table->timestamp('last_trip_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Customer rollback is disabled: preserve Core identities and use a reviewed forward change.');
    }
};
