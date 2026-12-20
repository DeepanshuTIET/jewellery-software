<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemeInstallment extends Model
{
    /** @var list<string> How an installment can be collected. */
    public const METHODS = ['cash', 'upi', 'card', 'bank_transfer', 'cheque'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'paid_date' => 'date'];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GoldScheme::class, 'gold_scheme_id');
    }
}
