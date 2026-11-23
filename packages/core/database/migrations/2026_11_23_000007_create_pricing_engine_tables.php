<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('core.connection'));
        $schema->create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        $schema->create('vehicle_category_rates', function (Blueprint $table) {
            $table->id();
            $table->string('category')->unique();
            $table->unsignedBigInteger('price_per_mile_minor')->nullable();
            $table->unsignedBigInteger('minimum_trip_minor')->default(0);
            $table->unsignedBigInteger('price_per_hour_minor')->nullable();
            $table->unsignedSmallInteger('minimum_hours')->default(1);
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        $schema->create('distance_pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('category')->index();
            $table->decimal('min_miles', 9, 3);
            $table->decimal('max_miles', 9, 3)->nullable();
            $table->string('calculation_type', 16);
            $table->unsignedBigInteger('price_minor');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        $schema->create('pricing_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        $schema->create('pricing_zone_zip_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_zone_id')->constrained('pricing_zones')->cascadeOnDelete();
            $table->string('zip_code', 5);
            $table->string('active_zip', 5)->nullable()->unique();
            $table->unique(['pricing_zone_id', 'zip_code'], 'pricing_zone_zip_membership');
            $table->timestamps();
        });
        $schema->create('zone_pricing_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('origin_zone_id')->constrained('pricing_zones')->restrictOnDelete();
            $table->foreignId('destination_zone_id')->constrained('pricing_zones')->restrictOnDelete();
            $table->string('category');
            $table->unsignedBigInteger('fixed_price_minor');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['origin_zone_id', 'destination_zone_id', 'category'], 'pricing_zone_pair_category');
        });
        $schema->create('pricing_revisions', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamps();
        });
        $schema->create('pricing_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('revision')->index();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resource', 32);
            $table->unsignedBigInteger('resource_id');
            $table->json('before')->nullable();
            $table->json('after');
            $table->timestamp('created_at');
        });
        $schema->create('pricing_quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('service_type', 32);
            $table->string('category');
            $table->string('vehicle_option_id', 128);
            $table->json('request');
            $table->string('request_fingerprint', 64);
            $table->json('public_quote');
            $table->json('snapshot');
            $table->unsignedBigInteger('total_minor');
            $table->string('currency', 3)->default('USD');
            $table->dateTime('expires_at')->index();
            $table->foreignId('accepted_trip_id')->nullable()->unique()->constrained('trips')->restrictOnDelete();
            $table->string('status', 24)->default('available')->index();
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
        });
        $db = $schema->getConnection();
        $now = now();
        foreach (['point_to_point' => 'Point to Point', 'airport' => 'Airport Transfer',
            'hourly' => 'Hourly / As Directed', 'round_trip' => 'Round Trip'] as $order => $name) {
            $db->table('service_types')->insert(['slug' => $order, 'name' => $name, 'description' => null,
                'is_active' => true, 'sort_order' => array_search($order, ['point_to_point', 'airport', 'hourly', 'round_trip'], true),
                'created_at' => $now, 'updated_at' => $now]);
        }
        $db->table('pricing_revisions')->insert(['id' => 1, 'revision' => 0, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve pricing configuration, quotes and accepted Trip evidence; use a reviewed forward migration.');
    }
};
