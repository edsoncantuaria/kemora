<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table): void {
            $table->string('tenant_phone', 30)->nullable()->after('tenant_document');
            $table->string('adjustment_index', 20)->nullable()->after('adjustment_note');
            $table->string('scheduled_adjustment_index', 20)->nullable()->after('adjustment_index');
            $table->decimal('scheduled_adjustment_rate', 6, 2)->nullable()->after('scheduled_adjustment_index');
            $table->unsignedInteger('scheduled_adjustment_cents')->nullable()->after('scheduled_adjustment_rate');
            $table->date('scheduled_from_month')->nullable()->after('scheduled_adjustment_cents');
            $table->json('checklist')->nullable()->after('scheduled_from_month');
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table): void {
            $table->dropColumn([
                'tenant_phone',
                'adjustment_index',
                'scheduled_adjustment_index',
                'scheduled_adjustment_rate',
                'scheduled_adjustment_cents',
                'scheduled_from_month',
                'checklist',
            ]);
        });
    }
};
