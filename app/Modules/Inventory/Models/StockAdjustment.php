<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Models\Branch;

class StockAdjustment extends Model
{
    protected $guarded = ['id'];
    public function branch() { return $this->belongsTo(Branch::class); }
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
}

