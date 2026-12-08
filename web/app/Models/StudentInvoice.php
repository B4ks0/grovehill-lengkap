<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentInvoice extends Model
{
    protected $table = 'v_student_invoices';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'package_starts_on' => 'date',
            'projected_end_on' => 'date',
            'completed_on' => 'date',
            'due_on' => 'date',
            'paid_on' => 'date',
        ];
    }

    public function getPackageLabelAttribute(): string
    {
        return $this->billing_package_id ? 'Paket '.$this->package_no.' · '.$this->session_quota.' pertemuan' : 'Riwayat '.$this->period_month.' '.$this->period_year;
    }

    public function getPackagePeriodAttribute(): string
    {
        return $this->billing_package_id && $this->package_starts_on
            ? 'Mulai '.$this->package_starts_on->locale('id')->translatedFormat('d M Y')
            : $this->period_month.' '.$this->period_year;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getBalanceAttribute(): int
    {
        return max(0, $this->amount - $this->paid_amount);
    }

    public function getPaymentProgressAttribute(): int
    {
        if ($this->amount <= 0) {
            return 0;
        }

        return min(100, (int) round(($this->paid_amount / $this->amount) * 100));
    }
}
