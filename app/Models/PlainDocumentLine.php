<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlainDocumentLine extends Model
{
    protected $fillable = ['label', 'amount', 'sort_order'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(PlainDocument::class, 'plain_document_id');
    }
}
