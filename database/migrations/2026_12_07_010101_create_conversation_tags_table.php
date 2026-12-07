<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FP EPL: tags assigned to conversations by the auto triage.
 */
class CreateConversationTagsTable extends Migration
{
    public function up()
    {
        Schema::create('conversation_tags', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('conversation_id');
            $table->string('name', 50);
            $table->timestamps();

            $table->unique(['conversation_id', 'name']);
            $table->index('name');
        });
    }

    public function down()
    {
        Schema::dropIfExists('conversation_tags');
    }
}
