<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'contact_phone_number',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'description_preview',
        'description_size',
    ];

    /**
     * Get the user that created the post
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get description limited to 512 characters for preview
     */
   public function getDescriptionPreviewAttribute(): string
{
    if (is_null($this->description)) {
        return '';
    }
    
    return Str::limit($this->description, 512);
}
    /**
     * Get description size in bytes
     */
   public function getDescriptionSizeAttribute(): int
{
    if (is_null($this->description)) {
        return 0;
    }
    
    return strlen($this->description);
}

    /**
     * Check if the description exceeds 2KB limit
     */
   public function exceedsDescriptionLimit(): bool
{
    return $this->description_size > 2048; // This will now work correctly since description_size handles null
}

    /**
     * Scope to get only active posts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get posts ordered by most recent first
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope to get posts by other users (excluding current user)
     */
    public function scopeByOtherUsers($query, $currentUserId)
    {
        return $query->where('user_id', '!=', $currentUserId);
    }

    /**
     * Scope to get posts with user information
     */
    public function scopeWithUser($query)
    {
        return $query->with('user:id,username,email,mobile_number');
    }

    /**
     * Check if the post belongs to the given user
     */
    public function belongsToUser(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Get formatted created date
     */
    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->format('M d, Y \a\t h:i A');
    }
}