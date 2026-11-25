<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxPayment extends Model
{
    use HasFactory;

    public const TAX_TYPE_PPN = 'PPN';

    public const PPN_KELUARAN_CODE = '20301';
    public const PPN_MASUKAN_CODE = '10701';
    public const PPN_LEBIH_BAYAR_CODE = '10703';

    public const STATUS_POSTED = 'POSTED';

    public const PPN_STATUS_KURANG_BAYAR = 'KURANG_BAYAR';
    public const PPN_STATUS_LEBIH_BAYAR = 'LEBIH_BAYAR';
    public const PPN_STATUS_NIHIL = 'NIHIL';

    protected $table = 'tax_payments';

    protected $fillable = [
        'tax_type',
        'tax_account_code',
        'tax_label',
        'tax_period_year',
        'tax_period_month',
        'payment_date',
        'cast_account_id',
        'ntpn',
        'ppn_keluaran',
        'ppn_masukan',
        'ppn_masukan_credited',
        'ppn_overpayment_added',
        'ppn_overpayment_used',
        'ppn_status',
        'nominal_paid',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tax_period_year' => 'integer',
        'tax_period_month' => 'integer',
        'payment_date' => 'date',
        'ppn_keluaran' => 'float',
        'ppn_masukan' => 'float',
        'ppn_masukan_credited' => 'float',
        'ppn_overpayment_added' => 'float',
        'ppn_overpayment_used' => 'float',
        'nominal_paid' => 'float',
    ];

    public static function getTaxOptions(): array
    {
        return [
            self::TAX_TYPE_PPN => [
                'code' => self::PPN_KELUARAN_CODE,
                'label' => 'PPN (Pajak Pertambahan Nilai)',
                'short_label' => 'PPN',
                'group' => 'ppn',
                'default_name' => 'PPN Keluaran',
                'account_type' => 'Liabilities',
                'finance_statement' => 'Balance Sheet',
            ],
            '50304' => [
                'code' => '50304',
                'label' => '50304 • PPH 21',
                'short_label' => 'PPh 21 (50304)',
                'group' => 'expense',
                'default_name' => 'PPH 21',
                'account_type' => 'Expense',
                'finance_statement' => 'Income Statement',
            ],
            '50305' => [
                'code' => '50305',
                'label' => '50305 • PPH 25/29',
                'short_label' => 'PPh 25/29 (50305)',
                'group' => 'expense',
                'default_name' => 'PPH 25/29',
                'account_type' => 'Expense',
                'finance_statement' => 'Income Statement',
            ],
            '50306' => [
                'code' => '50306',
                'label' => '50306 • PPh (Omzet)',
                'short_label' => 'PPh Omzet (50306)',
                'group' => 'expense',
                'default_name' => 'PPh (Omzet)',
                'account_type' => 'Expense',
                'finance_statement' => 'Income Statement',
            ],
            '20302' => [
                'code' => '20302',
                'label' => '20302 • Hutang PPh 21',
                'short_label' => 'Hutang PPh 21',
                'group' => 'liability',
                'default_name' => 'Hutang PPh 21',
                'account_type' => 'Liabilities',
                'finance_statement' => 'Balance Sheet',
            ],
            '20303' => [
                'code' => '20303',
                'label' => '20303 • Hutang PPh Badan',
                'short_label' => 'Hutang PPh Badan',
                'group' => 'liability',
                'default_name' => 'Hutang PPh Badan',
                'account_type' => 'Liabilities',
                'finance_statement' => 'Balance Sheet',
            ],
            '20304' => [
                'code' => '20304',
                'label' => '20304 • Hutang PPh Unifikasi (PPh 23 / 4(2))',
                'short_label' => 'Hutang PPh Unifikasi',
                'group' => 'liability',
                'default_name' => 'Hutang PPh Unifikasi',
                'account_type' => 'Liabilities',
                'finance_statement' => 'Balance Sheet',
            ],
        ];
    }

    public static function getAllowedTaxTypes(): array
    {
        return array_keys(self::getTaxOptions());
    }

    public static function getMonthNames(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    public static function formatPeriod(int $month, int $year): string
    {
        $months = self::getMonthNames();
        $monthName = $months[$month] ?? (string) $month;
        return $monthName . ' ' . $year;
    }

    public static function ensureTaxAccountsExist(): void
    {
        $requiredAccounts = [
            ['code' => '107', 'name' => 'Pajak Dibayar Dimuka', 'level' => 2, 'type' => 'Assets', 'finance_statement' => 'Balance Sheet'],
            ['code' => self::PPN_MASUKAN_CODE, 'name' => 'PPN Masukan', 'level' => 3, 'type' => 'Assets', 'finance_statement' => 'Balance Sheet'],
            ['code' => self::PPN_LEBIH_BAYAR_CODE, 'name' => 'Lebih Bayar PPN', 'level' => 3, 'type' => 'Assets', 'finance_statement' => 'Balance Sheet'],
            ['code' => '203', 'name' => 'Hutang Pajak', 'level' => 2, 'type' => 'Liabilities', 'finance_statement' => 'Balance Sheet'],
            ['code' => self::PPN_KELUARAN_CODE, 'name' => 'PPN Keluaran', 'level' => 3, 'type' => 'Liabilities', 'finance_statement' => 'Balance Sheet'],
            ['code' => '20302', 'name' => 'Hutang PPh 21', 'level' => 3, 'type' => 'Liabilities', 'finance_statement' => 'Balance Sheet'],
            ['code' => '20303', 'name' => 'Hutang PPh Badan', 'level' => 3, 'type' => 'Liabilities', 'finance_statement' => 'Balance Sheet'],
            ['code' => '20304', 'name' => 'Hutang PPh Unifikasi', 'level' => 3, 'type' => 'Liabilities', 'finance_statement' => 'Balance Sheet'],
            ['code' => '503', 'name' => 'Beban Pajak dan Bunga', 'level' => 2, 'type' => 'Expense', 'finance_statement' => 'Income Statement'],
            ['code' => '50304', 'name' => 'PPH 21', 'level' => 3, 'type' => 'Expense', 'finance_statement' => 'Income Statement'],
            ['code' => '50305', 'name' => 'PPH 25/29', 'level' => 3, 'type' => 'Expense', 'finance_statement' => 'Income Statement'],
            ['code' => '50306', 'name' => 'PPh (Omzet)', 'level' => 3, 'type' => 'Expense', 'finance_statement' => 'Income Statement'],
        ];

        foreach ($requiredAccounts as $acct) {
            Account::firstOrCreate(
                ['code' => $acct['code']],
                [
                    'name' => $acct['name'],
                    'level' => $acct['level'],
                    'type' => $acct['type'],
                    'finance_statement' => $acct['finance_statement'],
                    'is_active' => 1,
                ]
            );
        }
    }

    public static function getAvailableOverpaymentBalance(): float
    {
        $account = Account::where('code', self::PPN_LEBIH_BAYAR_CODE)->first();
        if (!$account) {
            return 0.0;
        }

        $balance = (float) JournalEntry::where('account_id', $account->id)
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as balance')
            ->value('balance');

        return max(0.0, round($balance, 2));
    }

    public function getPeriodLabelAttribute(): string
    {
        return self::formatPeriod($this->tax_period_month, $this->tax_period_year);
    }

    public function cast_account()
    {
        return $this->belongsTo(CastAccount::class, 'cast_account_id');
    }

    public function journal_entries()
    {
        return $this->morphMany(JournalEntry::class, 'reference');
    }

    public function account_transaction()
    {
        return $this->morphOne(AccountTransaction::class, 'reference');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
