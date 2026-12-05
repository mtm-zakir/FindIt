<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'category_id',
        'type',
        'title',
        'description',
        'date_occurred',
        'location',
        'image_path',
        'status',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_occurred' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * Scope to publicly visible listings.
     *
     * @param  Builder<Item>  $query
     * @return Builder<Item>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'claim_pending', 'recovered']);
    }

    /**
     * Get human-readable status label.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending_approval' => 'Pending Approval',
            'published' => 'Published',
            'claim_pending' => 'Claim Pending',
            'recovered' => 'Recovered',
            'closed' => 'Closed',
            'rejected' => 'Rejected',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }
}
