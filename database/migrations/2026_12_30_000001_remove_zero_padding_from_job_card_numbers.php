<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('job_cards')->orderBy('id')->chunkById(500, function ($cards): void {
            foreach ($cards as $card) {
                DB::table('job_cards')->where('id', $card->id)->update([
                    'job_card_number' => 'VA-JC-' . $card->id,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('job_cards')->orderBy('id')->chunkById(500, function ($cards): void {
            foreach ($cards as $card) {
                DB::table('job_cards')->where('id', $card->id)->update([
                    'job_card_number' => 'VA-JC-' . str_pad((string) $card->id, 7, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }
};
