<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_rules', function (Blueprint $table) {
            // Every rule made before this was a birthday rule.
            $table->string('based_on', 20)->default('birthday')->after('name');
            $table->date('send_on')->nullable()->after('days');
            $table->text('conditions')->nullable()->after('send_time');
        });

        foreach (DB::table('message_rules')->whereNotNull('site_id')->get(['id', 'site_id']) as $rule) {
            DB::table('message_rules')->where('id', $rule->id)
                ->update(['conditions' => json_encode(['sites' => [(int) $rule->site_id]])]);
        }

        Schema::table('message_rules', fn (Blueprint $table) => $table->dropConstrainedForeignId('site_id'));

        Schema::table('message_logs', function (Blueprint $table) {
            // The birthday a message was for, or "once" for rules that write to each person a single time.
            $table->string('occasion', 20)->default('once')->after('birthday_on');
        });
        DB::table('message_logs')->update(['occasion' => DB::raw('birthday_on')]);
        Schema::table('message_logs', fn (Blueprint $table) => $table->unique(['message_rule_id', 'phone', 'occasion']));
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropUnique(['message_rule_id', 'phone', 'birthday_on']);
            $table->dropColumn('birthday_on');
        });
    }

    public function down(): void
    {
        // Only birthday rules for everyone or for one site exist in the older version.
        // Anything else is removed, because there it would write to the wrong people.
        foreach (DB::table('message_rules')->get() as $rule) {
            $conditions = json_decode($rule->conditions ?? '[]', true);
            $fits = $rule->based_on === 'birthday'
                && (! $conditions || (array_keys($conditions) === ['sites'] && count($conditions['sites']) === 1));
            if (! $fits) {
                DB::table('message_rules')->where('id', $rule->id)->delete();
            }
        }

        Schema::table('message_logs', fn (Blueprint $table) => $table->date('birthday_on')->nullable()->after('name'));
        DB::table('message_logs')->where('occasion', 'once')->delete();
        DB::table('message_logs')->update(['birthday_on' => DB::raw('occasion')]);
        Schema::table('message_logs', fn (Blueprint $table) => $table->unique(['message_rule_id', 'phone', 'birthday_on']));
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropUnique(['message_rule_id', 'phone', 'occasion']);
            $table->dropColumn('occasion');
        });

        Schema::table('message_rules', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('send_time')->constrained('sites')->cascadeOnDelete();
        });
        foreach (DB::table('message_rules')->whereNotNull('conditions')->get(['id', 'conditions']) as $rule) {
            $site = json_decode($rule->conditions, true)['sites'][0] ?? null;
            if ($site && ! DB::table('sites')->where('id', $site)->exists()) {
                DB::table('message_rules')->where('id', $rule->id)->delete();
                continue;
            }
            DB::table('message_rules')->where('id', $rule->id)->update(['site_id' => $site]);
        }
        Schema::table('message_rules', fn (Blueprint $table) => $table->dropColumn(['based_on', 'send_on', 'conditions']));
    }
};
