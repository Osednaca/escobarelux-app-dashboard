<?php

use EscobareLux\Core\Trips\DriverRetentionSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('core.connection'));
        $foreignKey = (new DriverRetentionSchema)->legacyForeignKey($schema->getConnection());
        $schema->table('trips', function (Blueprint $table) use ($foreignKey) {
            $table->dropForeign($foreignKey['name'] ?? ['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete()->onUpdate($foreignKey['on_update']);
            $table->decimal('driver_profit_percentage_at_deletion', 5, 2)->nullable();
            $table->dateTime('driver_deleted_at')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Retention rollback is disabled: preserve Core Trips and verified deletion captures.');
    }
};
