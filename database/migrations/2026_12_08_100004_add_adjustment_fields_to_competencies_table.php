<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competencies', function (Blueprint $table): void {
            $table->boolean('manually_adjusted')->default(false)->after('payment_method');
            $table->string('adjust_note', 255)->nullable()->after('manually_adjusted');
        });
    }

    public function down(): void
    {
        Schema::table('competencies', function (Blueprint $table): void {
            $table->dropColumn(['manually_adjusted', 'adjust_note']);
        });
    }
};
