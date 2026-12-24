<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set($key, $value)
    {
        return self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Rekening yang ditulis di pesan WhatsApp. */
    public static function rekening(): string
    {
        $isi = self::get('bank_info');

        return $isi && ! str_contains($isi, '1234567890') ? $isi : 'BCA 6390086774 a.n Hizqia Chandra Wiguno';
    }
}
