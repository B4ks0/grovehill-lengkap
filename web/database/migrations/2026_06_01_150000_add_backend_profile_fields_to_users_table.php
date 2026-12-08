<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('backend_student_id')->nullable()->unique()->after('id');
            $table->string('nickname')->nullable()->after('name');
            $table->unsignedTinyInteger('age')->nullable()->after('guardian_name');
            $table->string('gender')->nullable()->after('age');
            $table->string('domicile')->nullable()->after('gender');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['backend_student_id']);
            $table->dropColumn(['backend_student_id', 'nickname', 'age', 'gender', 'domicile']);
        });
    }
};
