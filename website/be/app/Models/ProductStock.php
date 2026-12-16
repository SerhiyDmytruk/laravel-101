<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductStock extends Model
{
    /** @use HasFactory<\Database\Factories\ProductStockFactory> */
    use HasFactory;

    protected $fillable = [
        'product_id',
        'qty',
        'im_timestamp',
    ];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'im_timestamp' => 'immutable_datetime',
        ];
    }

    public function product() : BelongsTo {
        return $this->belongsTo(Product::class);
    }
}
