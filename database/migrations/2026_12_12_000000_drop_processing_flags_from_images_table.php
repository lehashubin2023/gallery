<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn(['is_minified', 'is_copied_to_reserve_storage']);
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->unsignedTinyInteger('is_minified')->default(0);
            $table->unsignedTinyInteger('is_copied_to_reserve_storage')->default(0);
        });
    }
};
