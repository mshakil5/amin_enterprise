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
        Schema::table('users', function (Blueprint $table) {
            // is_employee: boolean stored as tinyint(1), default 0 (not an employee)
            $table->boolean('is_employee')->default(true)->after('role_id');

            // salary: double, nullable (e.g. monthly/yearly salary)
            $table->double('salary')->nullable()->after('is_employee');

            // loan: double, nullable (outstanding loan amount)
            $table->double('loan')->nullable()->after('salary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_employee', 'salary', 'loan']);
        });
    }
};
