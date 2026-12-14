<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Policy extends Model
{
    use HasFactory;

    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'user_id', 'yasmina_id', 'insurance_provider', 'price', 'status',
        'customer_name', 'customer_name_ar', 'customer_email', 'customer_phone',
        'customer_birthdate', 'customer_nationality', 'customer_national_id',
        'property_cost', 'contents_cost', 'building_type', 'building_age',
        'apartment_size', 'address', 'start_date',
        'payment_url', 'policy_document_url', 'invoice_url',
    ];

    protected function casts(): array
    {
        return [
            'address' => 'array',
            'customer_birthdate' => 'date',
            'start_date' => 'date',
            'price' => 'decimal:2',
            'property_cost' => 'decimal:2',
            'contents_cost' => 'decimal:2',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PolicyDocument::class);
    }

    public static function statusFromYasmina(int $status): string
    {
        return $status === 1 ? self::STATUS_PAID : self::STATUS_AWAITING_PAYMENT;
    }
}
