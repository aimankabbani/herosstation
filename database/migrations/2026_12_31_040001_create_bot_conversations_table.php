<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 32)->unique();
            $table->string('locale', 5)->default('ar');
            $table->json('state')->nullable(); // the question the bot is waiting on
            $table->boolean('needs_staff')->default(false); // the bot stays silent while this is on
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_conversation_id')->constrained('bot_conversations')->cascadeOnDelete();
            $table->string('sender', 10); // customer, bot, staff
            $table->text('body');
            $table->string('provider_message_id')->nullable()->unique(); // a message received twice is answered once
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_messages');
        Schema::dropIfExists('bot_conversations');
    }
};
