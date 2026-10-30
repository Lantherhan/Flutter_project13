<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('faculty_id')->constrained('users')->cascadeOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('status')->default('open');
            $t->timestamps();
            $t->index(['faculty_id', 'starts_at']);
        });

        Schema::create('consultations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('slot_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('topic')->nullable();
            $t->string('status')->default('pending');
            $t->string('cancelled_by')->nullable();
            $t->dateTime('reminder_at')->nullable();
            $t->string('reminder_status')->default('pending');
            $t->unsignedTinyInteger('reminder_attempts')->default(0);
            $t->dateTime('reminder_sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('waitlist_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('slot_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('status')->default('waiting');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('slots');
    }
};
