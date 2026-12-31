<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->string('issuer_company_name', 100)->nullable()->after('company_name')->index();
            $table->char('issuer_company_code', 2)->nullable()->after('issuer_company_name')->index();
        });

        DB::table('job_cards')
            ->whereNull('issuer_company_code')
            ->where('job_card_number', 'like', 'VA-JC-%')
            ->update([
                'issuer_company_name' => 'Victoria Apparel',
                'issuer_company_code' => 'VA',
            ]);

        Schema::create('job_card_number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->char('company_code', 2);
            $table->unsignedSmallInteger('sequence_year');
            $table->unsignedTinyInteger('sequence_month');
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();
            $table->unique(['company_code', 'sequence_year', 'sequence_month'], 'job_card_number_sequences_company_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_number_sequences');

        Schema::table('job_cards', function (Blueprint $table): void {
            $table->dropIndex(['issuer_company_name']);
            $table->dropIndex(['issuer_company_code']);
            $table->dropColumn(['issuer_company_name', 'issuer_company_code']);
        });
    }
};
