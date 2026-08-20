<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentLine extends Model
{
    protected $fillable = ['label', 'sort_order', 'amount'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
