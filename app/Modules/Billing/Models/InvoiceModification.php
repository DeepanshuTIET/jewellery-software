<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Models\User;

class InvoiceModification extends Model
{
    protected $guarded = ['id'];
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function user() { return $this->belongsTo(User::class); }
}

