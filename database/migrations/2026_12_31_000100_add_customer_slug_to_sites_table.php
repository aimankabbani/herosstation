<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Addresses that were already in use before every site had one.
     */
    private array $existing = [
        'bowling-hall' => 'bowling-station',
        'go-kart' => 'carting-station',
    ];

    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // Printed QR codes open this address, so it is kept apart from the page slug.
            $table->string('customer_slug')->nullable()->unique();
        });

        foreach (DB::table('sites')->get(['id', 'slug']) as $site) {
            $slug = strtolower($site->slug);

            DB::table('sites')->where('id', $site->id)->update([
                'customer_slug' => $this->existing[$slug] ?? $slug,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropUnique(['customer_slug']);
            $table->dropColumn('customer_slug');
        });
    }
};
