<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INITIAL_PEOPLE = [
        'Atif Butt', 'Seroz Amjad', 'Muhammad Mubashir', 'Muhammad Umer',
        'Muhammad Shehzad', 'Chand Bhatti', 'Muhammad Waqas', 'Muhammad Sajid',
    ];

    public function up(): void
    {
        Schema::create('job_card_persons', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->index();
            $table->string('status', 16)->default('active')->index();
            $table->string('active_name_key')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        foreach (self::INITIAL_PEOPLE as $name) {
            DB::table('job_card_persons')->insert([
                'name' => $name,
                'status' => 'active',
                'active_name_key' => mb_strtolower($name),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('job_cards', function (Blueprint $table): void {
            $table->foreignId('job_card_person_id')->nullable()->after('job_card_number')->index()
                ->constrained('job_card_persons')->restrictOnDelete();
        });

        // Link exact case-insensitive historical names to the seeded people. Preserve the old
        // text column unchanged as a snapshot and as a fallback for every unmatched value.
        $peopleByName = DB::table('job_card_persons')->get(['id', 'name'])
            ->keyBy(fn (object $person): string => mb_strtolower(trim($person->name)));
        $unmatchedNames = [];

        DB::table('job_cards')->select(['id', 'job_card_person'])->orderBy('id')->chunkById(500, function ($cards) use ($peopleByName, &$unmatchedNames): void {
            foreach ($cards as $card) {
                $legacyName = trim((string) $card->job_card_person);
                if ($legacyName === '') {
                    continue;
                }

                $key = mb_strtolower($legacyName);
                if (! isset($peopleByName[$key])) {
                    $unmatchedNames[$key] = $legacyName;
                    continue;
                }

                DB::table('job_cards')->where('id', $card->id)->update([
                    'job_card_person_id' => $peopleByName[$key]->id,
                ]);
            }
        });

        // Preserve unmatched historical names as inactive directory entries. This keeps every
        // nonblank historical association queryable without pretending it is one of the eight
        // current active people. The legacy text remains untouched in all cases.
        foreach ($unmatchedNames as $name) {
            $personId = DB::table('job_card_persons')->insertGetId([
                'name' => $name,
                'status' => 'inactive',
                'active_name_key' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $peopleByName[mb_strtolower(trim($name))] = (object) ['id' => $personId, 'name' => $name];
        }

        foreach ($unmatchedNames as $key => $name) {
            DB::table('job_cards')->whereNull('job_card_person_id')
                ->whereRaw('LOWER(TRIM(job_card_person)) = ?', [$key])
                ->update(['job_card_person_id' => $peopleByName[$key]->id]);
        }
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('job_card_person_id');
        });

        Schema::dropIfExists('job_card_persons');
    }
};
