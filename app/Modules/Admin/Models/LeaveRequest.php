<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Models\User;

class LeaveRequest extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['start_date' => 'date', 'end_date' => 'date']; }
    public function user() { return $this->belongsTo(User::class); }
}

