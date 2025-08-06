<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AddAmount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'goal_id',
        'amount',
        'status'
    ];

    protected $hidden = [
        'updated_at',
    ];

    public static function published()
    {
        return self::query()->where('status', 'Active');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function goal()
    {
        return $this->belongsTo(Goal::class);
    }

}
