<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('brief');
            $table->string('drive_link', 500);           // bahan mentah dari SVP
            $table->string('result_link', 500)->nullable(); // hasil edit dari Editor
            $table->string('priority', 10)->default('sedang'); // tinggi | sedang | rendah
            $table->string('status', 20)->default('baru');     // baru | dikerjakan | menunggu_review | revisi | selesai
            $table->date('deadline');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('revision_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'deadline']);
            $table->index(['assigned_to', 'status']);
            $table->index('completed_at');
        });

        Schema::create('video_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['video_id', 'created_at']);
            $table->index(['to_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_logs');
        Schema::dropIfExists('videos');
    }
};
