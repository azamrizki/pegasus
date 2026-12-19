<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the `(subject_type, subject_id)` index of the morph columns with `(subject_type, subject_id, id)`.
     * A record's history reads `WHERE subject = ? AND id < ? ORDER BY id DESC LIMIT 21`: with the id in the
     * index the rows come out already ordered and the scan stops after one page, instead of fetching and
     * sorting every row of the record (an operator is the subject of each of its sign-ins). The new index
     * starts with the same two columns, so every query the old one served still uses it.
     */
    public function up(): void
    {
        Schema::table('operator_logs', function (Blueprint $table) {
            $table->index(['subject_type', 'subject_id', 'id'], 'operator_logs_subject_history_index');
            $table->dropIndex(['subject_type', 'subject_id']);
        });
    }

    /**
     * Bring back the plain morph index.
     */
    public function down(): void
    {
        Schema::table('operator_logs', function (Blueprint $table) {
            $table->index(['subject_type', 'subject_id']);
            $table->dropIndex('operator_logs_subject_history_index');
        });
    }
};
