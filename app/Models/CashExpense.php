<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'amount',
        'expense_date',
        'category',
        'notes',
        'receipt_image',
        'recorded_by',
    ];

    protected $casts = [
        'amount' => 'integer',
        'expense_date' => 'date',
    ];

    public const KATEGORI = [
        'Konsumsi', 'Acara & Revival', 'Logistik & Perlengkapan', 'Multimedia & Desain', 'Musik & Sound',
        'Modal Dana Usaha', 'Transportasi & Operasional', 'Diakonia & Kasih', 'Lainnya',
    ];

    /**
     * URL Bukti Struk/Kwitansi
     */
    public function getReceiptUrlAttribute(): ?string
    {
        if (!$this->receipt_image) {
            return null;
        }

        if (str_starts_with($this->receipt_image, 'http')) {
            return $this->receipt_image;
        }

        if (str_starts_with($this->receipt_image, 'uploads/')) {
            return asset($this->receipt_image);
        }

        if (file_exists(public_path('uploads/cash_receipts/' . basename($this->receipt_image)))) {
            return asset('uploads/cash_receipts/' . basename($this->receipt_image));
        }

        if (file_exists(public_path('storage/' . $this->receipt_image))) {
            return asset('storage/' . $this->receipt_image);
        }

        return asset('uploads/cash_receipts/' . basename($this->receipt_image));
    }
}
