<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
        });

        // Backfill existing users safely with sanitized unique usernames.
        $usedUsernames = [];
        $users = DB::table('users')->select(['id', 'email', 'name'])->orderBy('id')->get();

        foreach ($users as $user) {
            $base = match ($user->email) {
                'admin@seoanalyst.test' => 'admin',
                'test@example.com' => 'analyst',
                default => Str::before((string) $user->email, '@') ?: (string) $user->name,
            };

            $sanitized = preg_replace('/[^a-z0-9._-]/', '', Str::lower($base)) ?? '';
            if (strlen($sanitized) < 3) {
                $sanitized = 'user_'.$user->id;
            }

            $candidate = Str::substr($sanitized, 0, 50);
            $suffix = 1;

            while (in_array($candidate, $usedUsernames, true)) {
                $suffixText = '_'.$suffix;
                $candidate = Str::substr($sanitized, 0, 50 - strlen($suffixText)).$suffixText;
                $suffix++;
            }

            $usedUsernames[] = $candidate;

            DB::table('users')
                ->where('id', $user->id)
                ->update(['username' => $candidate]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
