<?php

namespace App\Models;

use Webpatser\Uuid\Uuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Song extends Model
{
    use HasFactory;

    protected $guarded = [];
    public static function boot()
    {
        parent::boot();
        self::creating(function ($model) {
            $model->uuid = (string) Uuid::generate(4);
        });
    }

    public function artist()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function genre()
    {
        return $this->belongsTo(Genre::class);
    }
    public function language()
    {
        return $this->belongsTo(Language::class);
    }
    public function album()
    {
        return $this->belongsTo(Album::class);
    }
    public function likedUsers()
    {
        return $this->belongsToMany(User::class, 'song_likes');
    }
    public function getCoverImagePathAttribute()
    {
        $filePath = 'storage/song/images/' . $this->cover_image;
        if (!$this->cover_image || !file_exists(public_path($filePath))) {
            return asset('assets/media/books/11.png');
        }
        return asset($filePath);
    }
    public function getAudioFilePathAttribute()
    {
        $filePath = 'storage/song/audio/' . $this->audio_file;
        if (!$this->audio_file || !file_exists(public_path($filePath))) {
            return "#";
        }
        return asset($filePath);
    }
    public function getBackgroundFilePathAttribute()
    {
        $filePath = 'storage/song/images/' . $this->background;
        if (!$this->background || !file_exists(public_path($filePath))) {
            return asset('assets/media/books/11.png');
        }
        return asset($filePath);
    }
    public function getStreamCountAttribute()
    {
        if ($this->relationLoaded('streamLogs')) {
            return $this->streamLogs->count();
        }
        return $this->streamLogs()->count();
    }
    public function streamLogs()
    {
        return $this->hasMany(StreamLog::class);
    }
    public function getShareLinkAttribute(): string
    {
        $baseUrl = config('services.deeplink.base_url');
        if (empty($baseUrl) || $baseUrl === 'http://localhost') {
            $baseUrl = config('app.env') === 'production' ? 'https://wemu.online' : url('/');
        }
        $baseUrl = rtrim($baseUrl, '/');

        return "{$baseUrl}/song/" . encryptShareId($this->id);
    }
}
