<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('photo_path', 255)->nullable()->after('notes');
        });

        Schema::table('contracts', function (Blueprint $table): void {
            $table->string('tenant_email', 255)->nullable()->after('tenant_phone');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('api_token', 80)->nullable()->unique()->after('remember_token');
        });

        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id', 120)->unique();
            $table->string('type', 80);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('api_token');
        });
        Schema::table('contracts', function (Blueprint $table): void {
            $table->dropColumn('tenant_email');
        });
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn('photo_path');
        });
    }
};
