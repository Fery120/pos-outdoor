<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'late_grace_minutes' => '120',
        'late_fee_multiplier' => '1',
        'cashier_max_discount_percent' => '10',
        'retention_days' => '90',
    ];

    public $timestamps = false;

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value ?? $default ?? self::DEFAULTS[$key] ?? null;
    }
}
