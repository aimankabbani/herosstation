<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // phone_number holds the hall's number, so the customer's own number needs its own column.
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('customer_phone', 32)->nullable()->after('phone_number')->index();
            $table->string('locale', 5)->nullable()->after('customer_phone');
            $table->string('status', 20)->default('new')->after('locale'); // new, confirmed, cancelled
            $table->date('requested_date')->nullable()->after('status');
            $table->time('requested_time')->nullable()->after('requested_date');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', fn (Blueprint $table) => $table->dropIndex(['customer_phone']));
        Schema::table('reservations', fn (Blueprint $table) => $table->dropColumn([
            'customer_phone', 'locale', 'status', 'requested_date', 'requested_time',
        ]));
    }
};
