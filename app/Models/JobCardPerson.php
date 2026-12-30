<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'status'])]
#[Hidden(['deleted_at'])]
class JobCardPerson extends Model
{
    use SoftDeletes;

    protected $table = 'job_card_persons';

    protected function casts(): array
    {
        return ['status' => 'string'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $person): void {
            $person->active_name_key = $person->status === 'active'
                ? mb_strtolower(trim($person->name))
                : null;
        });
    }

    public function jobCards(): HasMany
    {
        return $this->hasMany(JobCard::class);
    }
}
