<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('core.connection'));
        foreach (['mobile_products', 'mobile_promotions', 'mobile_popups'] as $name) {
            $schema->create($name, function (Blueprint $table) {
                $table->string('id', 128)->primary();
                $table->boolean('active')->default(false);
                $table->string('type', 32)->nullable();
                $table->json('payload');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                // Null means all authenticated customers; otherwise an explicit allowlist.
                $table->json('customer_ids')->nullable();
                $table->unsignedInteger('maximum_impressions')->nullable();
                $table->timestamps();
            });
        }
        foreach (['mobile_memberships', 'mobile_packages', 'app_inbox_messages', 'mobile_loyalty_transactions'] as $name) {
            $schema->create($name, function (Blueprint $table) {
                $table->string('id', 128)->primary();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->json('payload');
                $table->timestamp('read_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'created_at', 'id']);
            });
        }
        foreach (['mobile_loyalty_accounts', 'mobile_referral_accounts'] as $name) {
            $schema->create($name, function (Blueprint $table) {
                $table->foreignId('customer_id')->primary()->constrained('customers')->restrictOnDelete();
                // Loyalty stores policy only: balances always come from the ledger.
                // Referral stores its configured summary; absence is unavailable.
                $table->json('payload');
                $table->timestamps();
            });
        }
        $schema->create('mobile_devices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('session_id')->index();
            $table->string('installation_id', 128)->unique();
            $table->string('token_hash', 64)->unique();
            $table->text('encrypted_token');
            $table->string('platform', 16);
            $table->string('app_version', 64);
            $table->string('preferred_language', 2);
            $table->timestamps();
        });
        $schema->create('mobile_popup_impressions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('popup_id', 128);
            $table->foreign('popup_id')->references('id')->on('mobile_popups')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('installation_id', 128);
            $table->timestamps();
            $table->index(['popup_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve shared customer engagement records; use a reviewed forward migration.');
    }
};
