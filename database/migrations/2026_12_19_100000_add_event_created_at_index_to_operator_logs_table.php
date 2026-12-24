<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the `event` index with `(event, created_at)`. The daily retention prune deletes
     * `WHERE event IN (...) AND created_at < ?`: with the date in the index it reads only the expired rows,
     * instead of every sign-in row still kept. The new index starts with `event`, so the queries the old one
     * served still use it.
     */
    public function up(): void
    {
        Schema::table('operator_logs', function (Blueprint $table) {
            $table->index(['event', 'created_at']);
            $table->dropIndex(['event']);
        });
    }

    /**
     * Bring back the plain `event` index.
     */
    public function down(): void
    {
        Schema::table('operator_logs', function (Blueprint $table) {
            $table->index('event');
            $table->dropIndex(['event', 'created_at']);
        });
    }
};
