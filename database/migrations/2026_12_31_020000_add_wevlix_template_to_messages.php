<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_rules', function (Blueprint $table) {
            $table->uuid('template_id')->nullable()->after('message');
            $table->json('template_values')->nullable()->after('template_id');
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->string('provider_message_id')->nullable()->after('status');
            $table->string('error')->nullable()->after('provider_message_id');
        });
    }

    public function down(): void
    {
        Schema::table('message_rules', fn (Blueprint $table) => $table->dropColumn(['template_id', 'template_values']));
        Schema::table('message_logs', fn (Blueprint $table) => $table->dropColumn(['provider_message_id', 'error']));
    }
};
