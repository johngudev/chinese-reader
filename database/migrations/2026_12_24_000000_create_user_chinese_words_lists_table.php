<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One row per user. Each column is a plain list of words:
     * ["办法", "安静"]. A word in neither list is unknown. No row at all
     * means the user's list has not been filled in yet.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_chinese_words_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('known_words')->nullable();
            $table->json('learning_words')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_chinese_words_lists');
    }
};
