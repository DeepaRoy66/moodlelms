<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->date('available_from')->nullable()->after('description');
            $table->date('available_until')->nullable()->after('due_date');
            $table->decimal('points_possible', 8, 2)->default(100)->after('available_until');
            $table->string('submission_type', 20)->default('both')->after('points_possible');
            $table->unsignedTinyInteger('max_attempts')->default(3)->after('submission_type');
            $table->boolean('allow_late')->default(true)->after('max_attempts');
            $table->string('status', 20)->default('published')->after('allow_late');
            $table->string('attachment_path')->nullable()->after('status');
            $table->string('attachment_name')->nullable()->after('attachment_path');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->unsignedSmallInteger('attempt_count')->default(1)->after('graded_at');
            $table->timestamp('submitted_at')->nullable()->after('attempt_count');
            $table->string('file_name')->nullable()->after('submitted_at');
        });

        Schema::create('submission_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->text('answer')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['submission_id', 'attempt_number']);
        });

        foreach (DB::table('submissions')->get() as $submission) {
            $submittedAt = $submission->updated_at ?? $submission->created_at ?? now();
            DB::table('submissions')->where('id', $submission->id)->update(['submitted_at' => $submittedAt]);
            DB::table('submission_attempts')->insert([
                'submission_id' => $submission->id,
                'attempt_number' => 1,
                'answer' => $submission->answer,
                'file_path' => $submission->file_path,
                'submitted_at' => $submittedAt,
                'created_at' => $submittedAt,
                'updated_at' => $submittedAt,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_attempts');
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['attempt_count', 'submitted_at', 'file_name']);
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn([
                'available_from', 'available_until', 'points_possible', 'submission_type',
                'max_attempts', 'allow_late', 'status', 'attachment_path', 'attachment_name',
            ]);
        });
    }
};
