<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The hall each old record belongs to => the customer address of the same site.
     */
    private array $halls = [
        1 => 'bowling-station',
        2 => 'carting-station',
        5 => 'space-planet',
    ];

    public function up(): void
    {
        Schema::table('phone_numbers', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->string('job')->nullable();
            $table->string('job_other')->nullable();
            $table->string('feedback')->nullable();
            $table->text('feedback_note')->nullable();
            $table->integer('hall_id')->nullable()->change();

            $table->unique(['phone', 'site_id']);
        });

        foreach ($this->halls as $hallId => $customerSlug) {
            $siteId = DB::table('sites')->where('customer_slug', $customerSlug)->value('id');

            if ($siteId) {
                DB::table('phone_numbers')->where('hall_id', $hallId)->update(['site_id' => $siteId]);
            }
        }
    }

    public function down(): void
    {
        // hall_id stays nullable: records added since then have no hall.
        Schema::table('phone_numbers', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropUnique(['phone', 'site_id']);
            $table->dropColumn(['site_id', 'job', 'job_other', 'feedback', 'feedback_note']);
        });
    }
};
