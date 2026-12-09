<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->decimal('grade', 8, 2)->nullable()->after('answer');
            $table->decimal('grade_out_of', 8, 2)->nullable()->after('grade');
            $table->text('feedback')->nullable()->after('grade_out_of');
            $table->timestamp('graded_at')->nullable()->after('feedback');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['grade', 'grade_out_of', 'feedback', 'graded_at']);
        });
    }
};
