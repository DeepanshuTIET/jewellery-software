<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OldGoldPurchase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'customer_declaration' => 'boolean',
            'refinery_transfer_date' => 'date',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Approved and still in the shop's custody. Gold exchanged on a bill is the usual refinery lot, so a
     * receipt adjusted on an invoice may go too; its status change keeps it from being adjusted again.
     */
    public function canGoToRefinery(): bool
    {
        return $this->status === 'approved' && $this->refinery_transfer_date === null;
    }

    /** Gold that left for the refinery or melting, or that was adjusted on a bill, is custody history. */
    public function isDeletable(): bool
    {
        return ! in_array($this->status, ['refinery_transferred', 'melted'], true) && $this->invoice_id === null;
    }
}
