<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migra os recibos visíveis do prefixo legado ZL- para KM- preservando
 * number_int, a sequência e os links já emitidos (o número é só cosmético).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('receipts')
            ->where('number', 'like', 'ZL-%')
            ->orderBy('id')
            ->get(['id', 'number'])
            ->each(function ($row): void {
                DB::table('receipts')
                    ->where('id', $row->id)
                    ->update(['number' => 'KM-'.substr((string) $row->number, 3)]);
            });
    }

    public function down(): void
    {
        DB::table('receipts')
            ->where('number', 'like', 'KM-%')
            ->orderBy('id')
            ->get(['id', 'number'])
            ->each(function ($row): void {
                DB::table('receipts')
                    ->where('id', $row->id)
                    ->update(['number' => 'ZL-'.substr((string) $row->number, 3)]);
            });
    }
};
