<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'job_card_number', 'job_card_person_id', 'job_card_person', 'company_name', 'card_date', 'paper', 'gsm', 'card_size',
    'tag_quantity', 'sheet_quantity', 'cutting_size', 'lamination', 'machine_man', 'press', 'color', 'varnish',
    'screen_printing', 'uv', 'pasting', 'die', 'die_cutting', 'eyelet', 'cord', 'foil', 'emboss', 'status',
    'dc_number', 'dc_quantity', 'invoice_number', 'invoice_quantity', 'remarks',
])]
#[Hidden(['deleted_at'])]
class JobCard extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'card_date' => 'date:Y-m-d',
            'tag_quantity' => 'integer',
            'sheet_quantity' => 'integer',
            'dc_quantity' => 'integer',
            'invoice_quantity' => 'integer',
            'varnish' => 'boolean',
            'screen_printing' => 'boolean',
            'uv' => 'boolean',
            'pasting' => 'boolean',
            'die' => 'boolean',
            'die_cutting' => 'boolean',
            'eyelet' => 'boolean',
            'cord' => 'boolean',
            'foil' => 'boolean',
            'emboss' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'job_card_number';
    }

    public function jobCardPerson(): BelongsTo
    {
        return $this->belongsTo(JobCardPerson::class);
    }
}
