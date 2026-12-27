<?php

namespace App\Models;

use Database\Factories\FakeNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FakeNotification extends Model
{
    /** @use HasFactory<FakeNotificationFactory> */
    use HasFactory;

    protected $fillable = [
        'subscription_id',
        'user_id',
        'stock_id',
        'triggered_price',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'triggered_price' => 'decimal:4',
            'delivered_at' => 'datetime',
        ];
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
