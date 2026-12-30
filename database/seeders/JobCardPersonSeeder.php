<?php

namespace Database\Seeders;

use App\Models\JobCardPerson;
use Illuminate\Database\Seeder;

class JobCardPersonSeeder extends Seeder
{
    private const PEOPLE = [
        'Atif Butt', 'Seroz Amjad', 'Muhammad Mubashir', 'Muhammad Umer',
        'Muhammad Shehzad', 'Chand Bhatti', 'Muhammad Waqas', 'Muhammad Sajid',
    ];

    public function run(): void
    {
        foreach (self::PEOPLE as $name) {
            $existing = JobCardPerson::query()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->first();

            if (! $existing) {
                JobCardPerson::query()->create(['name' => $name, 'status' => 'active']);
            }
        }
    }
}
