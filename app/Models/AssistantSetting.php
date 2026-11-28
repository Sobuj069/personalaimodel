<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AssistantSetting extends Model
{
    protected $fillable = ['key', 'value', 'is_encrypted'];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();
        if (! $row || $row->value === null || $row->value === '') {
            return $default;
        }

        try {
            return $row->is_encrypted ? Crypt::decryptString($row->value) : $row->value;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value, bool $encrypt = false): self
    {
        $stored = $value === null ? null : (string) $value;
        if ($encrypt && $stored !== null && $stored !== '') {
            $stored = Crypt::encryptString($stored);
        }

        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'is_encrypted' => $encrypt]
        );
    }
}
