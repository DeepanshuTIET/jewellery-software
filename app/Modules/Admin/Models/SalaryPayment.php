<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Models\User;

class SalaryPayment extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['paid_at' => 'date']; }
    public function user() { return $this->belongsTo(User::class); }
}

