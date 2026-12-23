<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->string('submission_type', 20)->default('individual');
            // Jumlah orang per kelompok, termasuk ketua. Null untuk modul individu.
            $table->unsignedTinyInteger('min_members')->nullable();
            $table->unsignedTinyInteger('max_members')->nullable();
        });

        Schema::table('submissions', function (Blueprint $table) {
            // Sama untuk semua revisi dari satu kelompok. Null untuk tugas individu.
            $table->uuid('group_key')->nullable()->index();
            $table->string('group_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['group_key']);
            $table->dropColumn(['group_key', 'group_name']);
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn(['submission_type', 'min_members', 'max_members']);
        });
    }
};
