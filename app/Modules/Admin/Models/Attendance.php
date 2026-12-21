<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;

class Attendance extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['date' => 'date']; }
    public function user() { return $this->belongsTo(User::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
}

