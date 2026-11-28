<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two bigger ways to help at home, for every kid, every day, once a day:
 * vacuuming the living room (20 points) and cleaning the whole house (50 points).
 * Added after the existing chores; parents can change them in Settings.
 */
return new class extends Migration
{
    private const CHORES = [
        ['passer-aspirateur-salon', 'Passer l’aspirateur (salon)', '🧹', 20],
        ['menage-toute-la-maison', 'Ménage de toute la maison', '🏠', 50],
    ];

    public function up(): void
    {
        $kids = DB::table('kids')->pluck('id');
        $position = (int) DB::table('chores')->max('position');
        foreach (self::CHORES as [$slug, $name, $emoji, $points]) {
            if (DB::table('chores')->where('slug', $slug)->exists()) {
                continue;
            }
            $id = DB::table('chores')->insertGetId([
                'slug' => $slug, 'name_fr' => $name, 'emoji' => $emoji, 'points' => $points, 'per_day' => 1, 'days' => 'all',
                'position' => ++$position, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('chore_kid')->insert($kids->map(fn ($kid): array => ['chore_id' => $id, 'kid_id' => $kid])->all());
        }
    }

    public function down(): void
    {
        foreach (self::CHORES as [$slug]) {
            $id = DB::table('chores')->where('slug', $slug)->value('id');
            // Kept if a kid already did it: the tasks point at the chore.
            if ($id !== null && ! DB::table('tasks')->where('chore_id', $id)->exists()) {
                DB::table('chores')->where('id', $id)->delete();
            }
        }
    }
};
