<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('core.connection'))->create('mobile_push_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title', 65);
            $table->string('body', 240);
            $table->string('destination_screen', 32);
            $table->string('destination_resource_id', 128)->nullable();
            // Segment specification (type, days, customer_ids, language, platform), never tokens.
            $table->json('audience');
            $table->string('status', 16)->index();
            $table->unsignedInteger('target_devices')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('pruned_count')->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve the push campaign audit trail; use a reviewed forward migration.');
    }
};
