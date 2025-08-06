<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Goal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'goal_type',
        'name',
        'goal_amount',
        'initial_balance',
        'icon_id',
        'image',
        'status'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'icon_id' => 'integer',
        'goal_amount' => 'string',
        'goal_type' => 'string',
        'initial_balance' => 'string',
        'name' => 'string',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function getIconAttribute($value){
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        if (request()->is('api/*') && !empty($value)) {
            return url(Storage::url($value));
        }
        return $value;
    }

    public function getImageAttribute($value){
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        if (request()->is('api/*') && !empty($value)) {
            return url(Storage::url($value));
        }
        return $value;
    }

    protected static function booted()
    {
        static::updating(function ($data) {
            if ($data->isDirty('icon')) {
                $oldIcon = $data->getOriginal('icon');
                if ($oldIcon && Storage::disk('public')->exists($oldIcon)) {
                    Storage::disk('public')->delete($oldIcon);
                }
            }

            if ($data->isDirty('image')) {
                $oldImage = $data->getOriginal('image');
                if ($oldImage && Storage::disk('public')->exists($oldImage)) {
                    Storage::disk('public')->delete($oldImage);
                }
            }
        });

    }

    public static function published()
    {
        return self::query()->where('status', 'Active');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function icon()
    {
        return $this->belongsTo(Icon::class);
    }

    public function addAmount()
    {
        return $this->hasMany(AddAmount::class);
    }

}
