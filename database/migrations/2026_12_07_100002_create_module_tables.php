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
        Schema::create('module_groups', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('alias')->unique();
            $table->string('label');
            $table->smallInteger('order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->unsignedSmallInteger('parent_id')->nullable();
            $table->unsignedSmallInteger('module_groups_id')->nullable();
            $table->jsonb('permission')->default('[]');
            $table->string('name');
            $table->string('alias')->nullable();
            $table->string('label');
            $table->string('icon')->nullable();
            $table->string('url')->nullable();
            $table->string('route_name')->nullable();
            $table->boolean('badge')->default(false);
            $table->string('badge_source')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('external')->default(false);
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('parent_id')->references('id')->on('modules')->nullOnDelete();
            $table->foreign('module_groups_id')->references('id')->on('module_groups')->nullOnDelete();

            $table->index(['parent_id', 'order']);
            $table->index(['module_groups_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modules');
        Schema::dropIfExists('module_groups');
    }
};
