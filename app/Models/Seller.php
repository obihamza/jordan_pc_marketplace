<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seller extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'national_id',
        'official_name',
        'national_id_image',
        'verification_status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(function (Seller $seller) {
            if (! $seller->isForceDeleting()) {
                $seller->removeProductsFromStore();
            }
        });
    }

    public function removeProductsFromStore(): int
    {
        $ids = Product::where('seller_id', $this->user_id)->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        $cartIds = CartItem::whereIn('product_id', $ids)->pluck('cart_id')->unique();

        CartItem::whereIn('product_id', $ids)->delete();
        Product::whereIn('id', $ids)->delete();

        Cart::whereIn('id', $cartIds)->get()->each->recalculateTotal();

        return $ids->count();
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', 'approved');
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->verification_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->verification_status === 'rejected';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_id', 'user_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'seller_id', 'user_id');
    }
}
