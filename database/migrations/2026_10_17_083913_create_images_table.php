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
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pin_id')->constrained()->restrictOnDelete();

            $table->string('name');
            $table->tinyInteger('is_minified')
                ->default(0)
                ->unsigned();
            $table->tinyInteger('is_copied_to_reserve_storage')
                ->default(0)
                ->unsigned();
            $table->tinyInteger('position')
                ->default(1)
                ->unsigned();

            $table->unique(['pin_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
