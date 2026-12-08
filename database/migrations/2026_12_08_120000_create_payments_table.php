<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competency_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->date('paid_on')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('kind', 20)->default('integral');
            $table->unsignedTinyInteger('installment_no')->nullable();
            $table->unsignedTinyInteger('installment_total')->nullable();
            $table->string('installment_group', 64)->nullable();
            $table->date('due_on')->nullable();
            $table->foreignId('receipt_id')->nullable()->constrained('receipts')->nullOnDelete();
            $table->timestamps();

            $table->index(['competency_id', 'paid_on']);
            $table->index(['paid_on']);
            $table->index(['installment_group']);
            $table->index(['due_on']);
        });

        Schema::table('receipts', function (Blueprint $table): void {
            $table->foreignId('payment_id')->nullable()->after('competency_id')->constrained('payments')->nullOnDelete();
            $table->index(['payment_id']);
        });

        // Backfill: cria um Payment integral para cada competência já quitada
        $paidCompetencies = DB::table('competencies')
            ->whereNotNull('received_at')
            ->orderBy('id')
            ->get(['id', 'amount_cents', 'received_at', 'payment_method', 'created_at', 'updated_at']);

        foreach ($paidCompetencies as $comp) {
            $activeReceipt = DB::table('receipts')
                ->where('competency_id', $comp->id)
                ->whereNull('cancelled_at')
                ->orderByDesc('id')
                ->first(['id']);

            $now = now();
            $paymentId = DB::table('payments')->insertGetId([
                'competency_id' => $comp->id,
                'amount_cents' => (int) $comp->amount_cents,
                'paid_on' => $comp->received_at,
                'payment_method' => $comp->payment_method ?: 'pix',
                'kind' => 'integral',
                'installment_no' => null,
                'installment_total' => null,
                'installment_group' => null,
                'due_on' => null,
                'receipt_id' => $activeReceipt?->id,
                'created_at' => $comp->created_at ?? $now,
                'updated_at' => $comp->updated_at ?? $now,
            ]);

            if ($activeReceipt !== null) {
                DB::table('receipts')
                    ->where('id', $activeReceipt->id)
                    ->update(['payment_id' => $paymentId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_id');
        });

        Schema::dropIfExists('payments');
    }
};
