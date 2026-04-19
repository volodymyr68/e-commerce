<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Customer extends Model
{
    use SoftDeletes;

    public const TYPE_INDIVIDUAL = 'individual';
    public const TYPE_BUSINESS   = 'business';

    protected $fillable = [
        'uuid',
        'erp_id', 'crm_id', 'user_id',
        'email', 'phone',
        'first_name', 'last_name',
        'company_name', 'tax_id', 'type',
        'is_active', 'is_verified',
        'email_verified_at', 'phone_verified_at',
        'language', 'currency', 'accepts_marketing',
        'version', 'erp_version', 'crm_version',
        'metadata', 'last_order_at',
    ];

    protected $casts = [
        'is_active'          => 'boolean',
        'is_verified'        => 'boolean',
        'accepts_marketing'  => 'boolean',
        'email_verified_at'  => 'datetime',
        'phone_verified_at'  => 'datetime',
        'last_order_at'      => 'datetime',
        'version'            => 'integer',
        'erp_version'        => 'integer',
        'crm_version'        => 'integer',
        'metadata'           => 'array',
    ];

    // Скрываем из сериализации — чтобы случайно не отдать наружу
    protected $hidden = ['erp_id', 'crm_id'];

    // Публичный ключ — UUID
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // Email всегда в lowercase (поддержка CHECK-ограничения из миграции)
    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = strtolower(trim($value));
    }

    // Телефон — нормализуем к E.164 (+380...). Упрощённо.
    public function setPhoneAttribute(string $value): void
    {
        $this->attributes['phone'] = preg_replace('/[^\d+]/', '', $value);
    }

    // Relations

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Scopes

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeRegistered(Builder $q): Builder
    {
        return $q->whereNotNull('user_id');
    }

    public function scopeGuests(Builder $q): Builder
    {
        return $q->whereNull('user_id');
    }

    // Business methods

    public function isRegistered(): bool
    {
        return $this->user_id !== null;
    }

    public function isGuest(): bool
    {
        return !$this->isRegistered();
    }

    public function isBusiness(): bool
    {
        return $this->type === self::TYPE_BUSINESS;
    }

    public function fullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function displayName(): string
    {
        return $this->isBusiness() && $this->company_name
            ? $this->company_name
            : $this->fullName();
    }

    /**
     * Блокировка для обновления. Только в DB::transaction().
     */
    public static function lockById(int $id): self
    {
        return static::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Найти или создать клиента по email — для гостевых заказов.
     * Используется в сервисе оформления заказа.
     */
    public static function findOrCreateGuest(
        string $email,
        string $phone,
        string $firstName,
        ?string $lastName = null,
    ): self {
        // Ищем существующего гостя (по email, среди незарегистрированных)
        $existing = static::guests()
            ->where('email', strtolower($email))
            ->first();

        if ($existing) {
            // Обновляем контакты, если поменялись
            $existing->update([
                'phone'      => $phone,
                'first_name' => $firstName,
                'last_name'  => $lastName ?? $existing->last_name,
            ]);
            return $existing;
        }

        return static::create([
            'uuid'       => Str::uuid(),
            'email'      => $email,
            'phone'      => $phone,
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'type'       => self::TYPE_INDIVIDUAL,
        ]);
    }
}