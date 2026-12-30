<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_rule_id')->constrained('message_rules')->cascadeOnDelete();
            $table->string('phone', 32);
            $table->string('name')->nullable();
            $table->date('birthday_on');
            $table->string('status', 20); // pending, sent, failed
            $table->unsignedTinyInteger('attempts')->default(1);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // One message per rule, phone and birthday, even if the customer signed up at several sites.
            $table->unique(['message_rule_id', 'phone', 'birthday_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_logs');
    }
};
