<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\SupabaseStorage;

class Track extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Track $track) {
            if ($track->status === 'published') {
                $track->approval_status = 'approved';
                $track->is_published = true;
                $track->submitted_at ??= now();
                $track->published_at ??= now();
            } elseif ($track->status === 'processing' && ! $track->approval_status) {
                $track->approval_status = 'pending';
                $track->is_published = false;
                $track->submitted_at ??= now();
            }
        });

        static::updating(function (Track $track) {
            if ($track->isDirty('status') && $track->status === 'published') {
                $track->approval_status = 'approved';
                $track->is_published = true;
                $track->published_at ??= now();
            }
        });
    }
    protected $fillable = [
        'title',
        'user_id',
        'artist_name',
        'album_id',
        'album',
        'genre_id',
        'audio_file',
        'cover_image',
        'status',
        'approval_status',
        'is_published',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'admin_comment',
        'published_at',
        'duration_seconds',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected $appends = ['audio_url', 'streaming_url', 'cover_url', 'genre_name', 'username'];

    public function getAudioUrlAttribute()
    {
        return SupabaseStorage::musicUrl($this->audio_file);
    }

    public function getStreamingUrlAttribute()
    {
        return $this->audio_file
            ? url('/api/tracks/'.$this->id.'/stream')
            : null;
    }

    public function getCoverUrlAttribute()
    {
        return SupabaseStorage::imageUrl($this->cover_image);
    }

    public function getGenreNameAttribute()
    {
        return $this->genre?->name;
    }

    public function getUsernameAttribute()
    {
        return $this->user?->username;
    }

    public function genre()
    {
        return $this->belongsTo(Genre::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePubliclyVisible($query)
    {
        return $query
            ->where('status', 'published')
            ->where('is_published', true)
            ->where('approval_status', 'approved');
    }
}
