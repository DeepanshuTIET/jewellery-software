<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Models\User;

class LabelPrintLog extends Model
{
    protected $guarded = ['id'];
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
    public function user() { return $this->belongsTo(User::class); }
}

