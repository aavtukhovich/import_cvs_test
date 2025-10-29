<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Product model
 * Maps to tblProductData table
 */
class Product extends Model
{
    protected $table = 'tblProductData';

    protected $primaryKey = 'intProductDataId';

    public const CREATED_AT = 'dtmAdded';
    public const UPDATED_AT = 'stmTimestamp';

    protected $fillable = [
        'strProductName',
        'strProductDesc',
        'strProductCode',
        'price',
        'stock',
        'dtmAdded',
        'dtmDiscontinued',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'dtmAdded' => 'datetime',
        'dtmDiscontinued' => 'datetime',
        'stmTimestamp' => 'datetime',
    ];
}
