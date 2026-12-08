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
        Schema::table('resource_items', function (Blueprint $table) {
            $table->unsignedBigInteger('backend_material_id')->nullable()->after('assigned_user_id')->unique();
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('backend_assignment_id')->nullable()->after('assigned_user_id')->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('resource_items', function (Blueprint $table) {
            $table->dropUnique(['backend_material_id']);
            $table->dropColumn('backend_material_id');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropUnique(['backend_assignment_id']);
            $table->dropColumn('backend_assignment_id');
        });
    }
};
