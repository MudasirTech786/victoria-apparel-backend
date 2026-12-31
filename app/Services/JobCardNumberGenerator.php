<?php

namespace App\Services;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use LogicException;

class JobCardNumberGenerator
{
    private const COMPANIES = [
        'VA' => 'Victoria Apparel',
        'RP' => 'Rohan Printers',
        'HM' => 'H & M',
        'DA' => 'Daynamites',
        'CP' => 'Castle Printers',
    ];

    public static function companies(): array
    {
        return self::COMPANIES;
    }

    public function companyName(string $companyCode): string
    {
        return self::COMPANIES[$companyCode] ?? throw new LogicException('The Job Card company code is not configured.');
    }

    public function nextNumber(string $companyCode): string
    {
        $period = Date::now('Asia/Karachi');
        $year = (int) $period->format('Y');
        $month = (int) $period->format('m');
        $timestamp = $period->toDateTimeString();

        DB::table('job_card_number_sequences')->insertOrIgnore([
            'company_code' => $companyCode,
            'sequence_year' => $year,
            'sequence_month' => $month,
            'last_sequence' => 0,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $counter = DB::table('job_card_number_sequences')
            ->where('company_code', $companyCode)
            ->where('sequence_year', $year)
            ->where('sequence_month', $month)
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            throw new LogicException('The Job Card number sequence could not be locked.');
        }

        $sequence = $counter->last_sequence + 1;

        DB::table('job_card_number_sequences')
            ->where('id', $counter->id)
            ->update(['last_sequence' => $sequence, 'updated_at' => $timestamp]);

        return sprintf('%s-%04d-%02d-%06d', $companyCode, $year, $month, $sequence);
    }
}
