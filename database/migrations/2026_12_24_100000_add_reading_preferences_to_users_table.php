<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // The reader's last choice. Empty = never chosen.
            $table->string('pinyin_mode', 16)->nullable()->after('panel_focus_words');         // none, new or all
            $table->unsignedTinyInteger('story_hsk_level')->nullable()->after('pinyin_mode');  // 1-9
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pinyin_mode', 'story_hsk_level']);
        });
    }
};
