<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('nim', 50)->index();
            $table->boolean('is_leader')->default(false);
            // Null berarti ikut nilai kelompok
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['submission_id', 'nim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_members');
    }
};
