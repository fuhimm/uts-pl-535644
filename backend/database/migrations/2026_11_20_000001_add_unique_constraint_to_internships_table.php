<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internships', function (Blueprint $table) {
            $table->unique(
                ['student_name', 'company_name', 'position'],
                'internships_student_company_position_unique'
            );
            $table->index(['student_name', 'status'], 'internships_student_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table) {
            $table->dropUnique('internships_student_company_position_unique');
            $table->dropIndex('internships_student_status_index');
        });
    }
};
