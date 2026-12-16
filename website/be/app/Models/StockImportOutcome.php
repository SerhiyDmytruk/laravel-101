<?php

namespace App\Models;

use App\Enums\StockImportOutcomeType;
use Illuminate\Database\Eloquent\Model;

class StockImportOutcome extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['sku', 'outcome', 'reason'];

    protected function casts(): array
    {
        return [
            'outcome' => StockImportOutcomeType::class,
        ];
    }
}
