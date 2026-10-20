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
            $table->string('name');
            $table->tinyInteger('is_minified')
                ->default(0)
                ->unsigned();
            $table->tinyInteger('is_copied_to_reserve_storage')
                ->default(0)
                ->unsigned();
            $table->tinyInteger('is_main')
                ->default(0)
                ->unsigned();
            $table->integer('group')
                ->nullable()
                ->unsigned();
            $table->text('description')
                ->nullable();
            // $table->text('meta_description')
            //     ->nullable();
            $table->timestamps();

            $table->index('group');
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
