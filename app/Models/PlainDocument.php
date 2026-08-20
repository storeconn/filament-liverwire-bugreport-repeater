<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlainDocument extends Model
{
    /** @use HasFactory<\Database\Factories\PlainDocumentFactory> */
    use HasFactory;

    protected $fillable = ['title'];

    public function lines(): HasMany
    {
        return $this->hasMany(PlainDocumentLine::class)->orderBy('sort_order');
    }
}
