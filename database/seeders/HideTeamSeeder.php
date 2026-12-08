<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

/**
 * Simeon (8 Dec 2026): hide the "Meet the team" section on About us; the nursery
 * will send a group photo instead. The people stay in the dashboard (Team members),
 * switched off, so the section returns by switching them back on.
 */
class HideTeamSeeder extends Seeder
{
    public function run(): void
    {
        TeamMember::query()->update(['is_active' => false]);
    }
}
