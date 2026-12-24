<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashInflow extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'amount',
        'received_date',
        'payer_name',
        'phone',
        'payment_method',
        'notes',
        'proof_image',
        'recorded_by',
    ];

    protected $casts = [
        'amount' => 'integer',
        'received_date' => 'date',
    ];

    public const KATEGORI = [
        'dana_usaha' => 'Dana usaha',
        'janji_iman' => 'Janji iman',
        'donatur' => 'Donatur',
        'lain_lain' => 'Lainnya',
    ];

    public function getKategoriAttribute(): string
    {
        return self::KATEGORI[$this->category] ?? 'Lainnya';
    }

    /**
     * URL Bukti Transfer / Kwitansi
     */
    public function getProofUrlAttribute(): ?string
    {
        if (!$this->proof_image) {
            return null;
        }

        if (str_starts_with($this->proof_image, 'http')) {
            return $this->proof_image;
        }

        if (str_starts_with($this->proof_image, 'uploads/')) {
            return asset($this->proof_image);
        }

        if (file_exists(public_path('uploads/cash_inflows/' . basename($this->proof_image)))) {
            return asset('uploads/cash_inflows/' . basename($this->proof_image));
        }

        if (file_exists(public_path('storage/' . $this->proof_image))) {
            return asset('storage/' . $this->proof_image);
        }

        return asset('uploads/cash_inflows/' . basename($this->proof_image));
    }
}
