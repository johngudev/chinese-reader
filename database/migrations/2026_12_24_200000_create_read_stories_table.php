<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The stories a user has marked as read, one row for each. No row =
     * not read.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('read_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('story_slug', 191);   // the story's folder name in content/stories
            $table->timestamp('read_at')->useCurrent();
            $table->unique(['user_id', 'story_slug']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('read_stories');
    }
};
