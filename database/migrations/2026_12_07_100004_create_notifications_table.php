<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32)->default('info')->index();
            $table->string('icon', 64)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('link')->nullable();
            $table->string('target', 16)->default('global');
            $table->foreignId('operator_id')->nullable()->constrained()->cascadeOnDelete();
            $table->jsonb('data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('operators')->nullOnDelete();
            $table->timestamps();

            $table->index(['target', 'created_at']);
            $table->index(['operator_id', 'created_at']);
        });

        Schema::create('notification_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['notification_id', 'operator_id']);
            $table->index(['operator_id', 'read_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_reads');
        Schema::dropIfExists('notifications');
    }
};
