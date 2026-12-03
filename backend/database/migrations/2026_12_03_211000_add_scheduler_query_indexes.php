<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->index(
                ['student_id', 'status', 'id'],
                'consultations_student_status_id_idx'
            );
            $table->index(
                ['status', 'reminder_status', 'reminder_at'],
                'consultations_reminder_dispatch_idx'
            );
        });

        Schema::table('waitlist_entries', function (Blueprint $table) {
            $table->index(
                ['slot_id', 'status', 'id'],
                'waitlist_slot_status_id_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('waitlist_entries', function (Blueprint $table) {
            $table->dropIndex('waitlist_slot_status_id_idx');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropIndex('consultations_reminder_dispatch_idx');
            $table->dropIndex('consultations_student_status_id_idx');
        });
    }
};
