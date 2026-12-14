<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('contractor_name');
            $table->string('contractor_document', 18);
            $table->string('contractor_address')->nullable();
            $table->string('provider_name');
            $table->string('provider_document', 18);
            $table->string('provider_address')->nullable();
            $table->text('object');
            $table->unsignedInteger('amount_cents');
            $table->string('payment_mode', 20)->default('avista');
            $table->unsignedSmallInteger('installments_count')->default(1);
            $table->date('first_due_on');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('forum_city');
            $table->char('forum_uf', 2);
            $table->text('extra_clause')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_contracts');
    }
};
