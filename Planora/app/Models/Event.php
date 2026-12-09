<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\EventStatus;

class Event extends Model
{
    //    
    protected $fillable = [
        'organizer_id', 'location_id', 'title', 'description', 'price', 'max_participants', 'min_age', 'status', 'starts_at', 'ends_at', 'image_url'
    ];

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'event_tag', 'event_id', 'tag_id');
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'registrations', 'event_id', 'user_id');
    }
    
    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
        ];
    }

    public function status(): ?string
    {
        return $this->status?->value;
    }

    public static function getEventRegistrateByUser($userId)
    {
        return self::whereHas('participants', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->get();
    }
}
