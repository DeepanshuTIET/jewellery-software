<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Purchases\Models\Supplier;

class DiamondStone extends Model
{
    protected $guarded = ['id'];
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function inventoryItem() { return $this->belongsTo(InventoryItem::class); }
}

