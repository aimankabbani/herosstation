<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('timing', 20); // before, on_day, after
            $table->unsignedSmallInteger('days')->default(0);
            $table->time('send_time');
            // Deleting a site deletes its rules, so they never fall back to "all sites".
            $table->foreignId('site_id')->nullable()->constrained('sites')->cascadeOnDelete();
            $table->text('message');
            $table->boolean('active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_rules');
    }
};
