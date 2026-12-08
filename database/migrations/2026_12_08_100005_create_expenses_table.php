<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('description', 255);
            $table->unsignedInteger('amount_cents');
            $table->date('spent_on');
            $table->boolean('deductible')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'spent_on']);
            $table->index(['property_id', 'spent_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
