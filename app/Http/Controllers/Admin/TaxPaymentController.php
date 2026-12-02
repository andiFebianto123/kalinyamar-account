<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\CustomHelper;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\CastAccount;
use App\Models\JournalEntry;
use App\Models\TaxPayment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TaxPaymentController extends Controller
{
    private function hasTaxPermission(array $permissionNames): bool
    {
        $user = backpack_user();
        if (!$user) {
            return false;
        }

        $permissions = $user->getAllPermissions();
        return $permissions->whereIn('name', array_merge($permissionNames, ['AKSES SEMUA MENU ACCOUNTING']))->count() > 0;
    }

    private function authorizeOrFail(array $permissionNames, bool $expectJson = false): void
    {
        if (!$this->hasTaxPermission($permissionNames)) {
            if ($expectJson) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengakses fitur ini.',
                ], 403));
            }
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
    }

    private function calculatePpnSummaryForPeriod(int $year, int $month): array
    {
        $acctKeluaran = Account::where('code', TaxPayment::PPN_KELUARAN_CODE)->first();
        $acctMasukan = Account::where('code', TaxPayment::PPN_MASUKAN_CODE)->first();

        $rawKeluaran = 0.0;
        $keluaranCount = 0;
        if ($acctKeluaran) {
            $keluaranAgg = JournalEntry::where('account_id', $acctKeluaran->id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->where(function ($q) {
                    $q->whereNull('reference_type')
                        ->orWhere('reference_type', '!=', TaxPayment::class);
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(debit), 0) as sum_debit, COALESCE(SUM(credit), 0) as sum_credit')
                ->first();

            $keluaranCount = (int) ($keluaranAgg->cnt ?? 0);
            $sumDebit = (float) ($keluaranAgg->sum_debit ?? 0);
            $sumCredit = (float) ($keluaranAgg->sum_credit ?? 0);

            if ($sumCredit > 0) {
                $rawKeluaran = max(0.0, $sumCredit - $sumDebit);
            } elseif ($sumDebit > 0) {
                // Backward compatibility for legacy 20301 invoice entries booked on debit
                $rawKeluaran = $sumDebit;
            }
        }

        $rawMasukan = 0.0;
        $masukanCount = 0;
        if ($acctMasukan) {
            $masukanAgg = JournalEntry::where('account_id', $acctMasukan->id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->where(function ($q) {
                    $q->whereNull('reference_type')
                        ->orWhere('reference_type', '!=', TaxPayment::class);
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(debit), 0) as sum_debit, COALESCE(SUM(credit), 0) as sum_credit')
                ->first();

            $masukanCount = (int) ($masukanAgg->cnt ?? 0);
            $sumDebit = (float) ($masukanAgg->sum_debit ?? 0);
            $sumCredit = (float) ($masukanAgg->sum_credit ?? 0);
            $rawMasukan = max(0.0, $sumDebit - $sumCredit);
        }

        $settledAgg = TaxPayment::where('tax_type', TaxPayment::TAX_TYPE_PPN)
            ->where('tax_period_year', $year)
            ->where('tax_period_month', $month)
            ->where('status', TaxPayment::STATUS_POSTED)
            ->selectRaw('COALESCE(SUM(ppn_keluaran), 0) as settled_keluaran, COALESCE(SUM(ppn_masukan_credited), 0) as settled_masukan')
            ->first();

        $settledKeluaran = (float) ($settledAgg->settled_keluaran ?? 0);
        $settledMasukan = (float) ($settledAgg->settled_masukan ?? 0);

        $ppnKeluaran = max(0.0, round($rawKeluaran - $settledKeluaran, 2));
        $ppnMasukan = max(0.0, round($rawMasukan - $settledMasukan, 2));

        $kurangBayar = 0.0;
        $lebihBayar = 0.0;
        if ($ppnKeluaran > $ppnMasukan) {
            $kurangBayar = round($ppnKeluaran - $ppnMasukan, 2);
            $ppnStatus = TaxPayment::PPN_STATUS_KURANG_BAYAR;
        } elseif ($ppnMasukan > $ppnKeluaran) {
            $lebihBayar = round($ppnMasukan - $ppnKeluaran, 2);
            $ppnStatus = TaxPayment::PPN_STATUS_LEBIH_BAYAR;
        } else {
            $ppnStatus = TaxPayment::PPN_STATUS_NIHIL;
        }

        return [
            'tax_type' => TaxPayment::TAX_TYPE_PPN,
            'period_year' => $year,
            'period_month' => $month,
            'period_label' => TaxPayment::formatPeriod($month, $year),
            'ppn_keluaran_code' => TaxPayment::PPN_KELUARAN_CODE,
            'ppn_masukan_code' => TaxPayment::PPN_MASUKAN_CODE,
            'ppn_lebih_bayar_code' => TaxPayment::PPN_LEBIH_BAYAR_CODE,
            'raw_keluaran' => round($rawKeluaran, 2),
            'raw_masukan' => round($rawMasukan, 2),
            'settled_keluaran' => round($settledKeluaran, 2),
            'settled_masukan' => round($settledMasukan, 2),
            'ppn_keluaran' => $ppnKeluaran,
            'ppn_masukan' => $ppnMasukan,
            'kurang_bayar' => $kurangBayar,
            'lebih_bayar' => $lebihBayar,
            'available_overpayment' => TaxPayment::getAvailableOverpaymentBalance(),
            'ppn_status' => $ppnStatus,
            'keluaran_count' => $keluaranCount,
            'masukan_count' => $masukanCount,
        ];
    }

    private function calculatePphSummaryForPeriod(string $taxType, int $year, int $month): array
    {
        $options = TaxPayment::getTaxOptions();
        $meta = $options[$taxType];

        $account = Account::where('code', $meta['code'])->first();
        $rawBalance = 0.0;
        $entryCount = 0;

        if ($account) {
            $agg = JournalEntry::where('account_id', $account->id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->where(function ($q) {
                    $q->whereNull('reference_type')
                        ->orWhere('reference_type', '!=', TaxPayment::class);
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(debit), 0) as sum_debit, COALESCE(SUM(credit), 0) as sum_credit')
                ->first();

            $entryCount = (int) ($agg->cnt ?? 0);
            $sumDebit = (float) ($agg->sum_debit ?? 0);
            $sumCredit = (float) ($agg->sum_credit ?? 0);
            $rawBalance = abs(round($sumDebit - $sumCredit, 2));
        }

        $settledAmount = (float) TaxPayment::where('tax_type', $taxType)
            ->where('tax_period_year', $year)
            ->where('tax_period_month', $month)
            ->where('status', TaxPayment::STATUS_POSTED)
            ->sum('nominal_paid');

        $recordedBalance = max(0.0, round($rawBalance - $settledAmount, 2));

        return [
            'tax_type' => $taxType,
            'account_code' => $meta['code'],
            'account_name' => $meta['default_name'],
            'tax_label' => $meta['label'],
            'group' => $meta['group'],
            'period_year' => $year,
            'period_month' => $month,
            'period_label' => TaxPayment::formatPeriod($month, $year),
            'raw_balance' => round($rawBalance, 2),
            'settled_amount' => round($settledAmount, 2),
            'recorded_balance' => $recordedBalance,
            'entry_count' => $entryCount,
        ];
    }

    public function index(Request $request)
    {
        $this->authorizeOrFail(['MENU INDEX FA PENYETORAN PAJAK']);

        TaxPayment::ensureTaxAccountsExist();

        $now = Carbon::now();
        $selectedYear = $request->query('year', (string) $now->year);
        if ($selectedYear !== 'all' && (!ctype_digit((string) $selectedYear) || (int) $selectedYear < 2000 || (int) $selectedYear > 2100)) {
            $selectedYear = (string) $now->year;
        }

        $baseQuery = TaxPayment::where('status', TaxPayment::STATUS_POSTED);
        if ($selectedYear !== 'all') {
            $baseQuery->whereYear('payment_date', (int) $selectedYear);
        }

        $stats = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(nominal_paid), 0) as total_paid')
            ->first();

        $totalPaidYear = (float) ($stats->total_paid ?? 0);
        $totalTransactions = (int) ($stats->total_count ?? 0);

        $currentPpnSummary = $this->calculatePpnSummaryForPeriod($now->year, $now->month);
        $availableOverpayment = (float) ($currentPpnSummary['available_overpayment'] ?? 0);

        $castAccounts = CastAccount::where('status', CastAccount::CASH)
            ->orderBy('name')
            ->get(['id', 'name', 'bank_name', 'no_account', 'account_id', 'total_saldo']);

        $minYear = min((int) $now->year - 3, 2024);
        $maxYear = (int) $now->year + 1;
        $years = range($maxYear, $minYear);

        $canCreate = $this->hasTaxPermission(['CREATE INDEX FA PENYETORAN PAJAK']);
        $canDelete = $this->hasTaxPermission(['DELETE INDEX FA PENYETORAN PAJAK']);

        return view('admin.tax-payment.index', [
            'title' => 'Penyetoran Pajak',
            'totalPaidYear' => $totalPaidYear,
            'totalTransactions' => $totalTransactions,
            'currentPpnSummary' => $currentPpnSummary,
            'availableOverpayment' => $availableOverpayment,
            'castAccounts' => $castAccounts,
            'taxOptions' => TaxPayment::getTaxOptions(),
            'months' => TaxPayment::getMonthNames(),
            'years' => $years,
            'selectedYear' => $selectedYear,
            'currentYear' => $now->year,
            'currentMonth' => $now->month,
            'todayDate' => $now->format('Y-m-d'),
            'canCreate' => $canCreate,
            'canDelete' => $canDelete,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $this->authorizeOrFail(['MENU INDEX FA PENYETORAN PAJAK'], true);

        $year = (string) $request->query('year', (string) Carbon::now()->year);
        if ($year !== 'all' && (!ctype_digit($year) || (int) $year < 2000 || (int) $year > 2100)) {
            $year = (string) Carbon::now()->year;
        }

        $baseQuery = TaxPayment::query()->leftJoin('cast_accounts', 'tax_payments.cast_account_id', '=', 'cast_accounts.id');
        if ($year !== 'all') {
            $baseQuery->whereYear('tax_payments.payment_date', (int) $year);
        }

        $recordsTotal = (clone $baseQuery)->count();

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $months = TaxPayment::getMonthNames();
            $matchedMonths = [];
            foreach ($months as $num => $name) {
                if (stripos($name, $search) !== false) {
                    $matchedMonths[] = $num;
                }
            }

            $baseQuery->where(function ($q) use ($search, $matchedMonths) {
                $q->where('tax_payments.tax_label', 'LIKE', "%{$search}%")
                    ->orWhere('tax_payments.tax_type', 'LIKE', "%{$search}%")
                    ->orWhere('tax_payments.ntpn', 'LIKE', "%{$search}%")
                    ->orWhere('tax_payments.nominal_paid', 'LIKE', "%{$search}%")
                    ->orWhere('tax_payments.tax_period_year', 'LIKE', "%{$search}%")
                    ->orWhere('cast_accounts.name', 'LIKE', "%{$search}%")
                    ->orWhere('cast_accounts.bank_name', 'LIKE', "%{$search}%");

                if (!empty($matchedMonths)) {
                    $q->orWhereIn('tax_payments.tax_period_month', $matchedMonths);
                }
            });
        }

        $recordsFiltered = (clone $baseQuery)->count();

        $orderColIdx = (int) $request->input('order.0.column', 4);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        switch ($orderColIdx) {
            case 0:
                $baseQuery->orderBy('tax_payments.tax_period_year', $orderDir)
                    ->orderBy('tax_payments.tax_period_month', $orderDir);
                break;
            case 1:
                $baseQuery->orderBy('tax_payments.tax_label', $orderDir);
                break;
            case 2:
                $baseQuery->orderBy('tax_payments.nominal_paid', $orderDir);
                break;
            case 3:
                $baseQuery->orderBy('tax_payments.ntpn', $orderDir);
                break;
            case 4:
            default:
                $baseQuery->orderBy('tax_payments.payment_date', $orderDir)
                    ->orderBy('tax_payments.id', $orderDir);
                break;
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $rows = $baseQuery->select([
            'tax_payments.*',
            'cast_accounts.name as cast_account_name',
            'cast_accounts.bank_name as cast_account_bank',
        ])->offset($start)->limit($length)->get();

        $taxOptions = TaxPayment::getTaxOptions();
        $canDelete = $this->hasTaxPermission(['DELETE INDEX FA PENYETORAN PAJAK']);

        $data = $rows->map(function (TaxPayment $item) use ($taxOptions, $canDelete) {
            $opt = $taxOptions[$item->tax_type] ?? null;
            $group = $opt['group'] ?? 'ppn';

            if ($item->cast_account_id) {
                $bankDisplay = trim(($item->cast_account_bank ? $item->cast_account_bank . ' - ' : '') . ($item->cast_account_name ?? ''));
            } elseif ($item->ppn_status === TaxPayment::PPN_STATUS_LEBIH_BAYAR) {
                $bankDisplay = 'Masuk Saldo 10703 (Kas Rp 0)';
            } elseif ((float) $item->ppn_overpayment_used > 0) {
                $bankDisplay = 'Lunas via Saldo 10703 (Kas Rp 0)';
            } else {
                $bankDisplay = 'Nihil (Kas Rp 0)';
            }

            return [
                'id' => $item->id,
                'period_label' => $item->period_label,
                'tax_type' => $item->tax_type,
                'tax_label' => $item->tax_label,
                'tax_group' => $group,
                'ppn_status' => $item->ppn_status,
                'ppn_overpayment_added' => (float) $item->ppn_overpayment_added,
                'ppn_overpayment_added_formatted' => 'Rp ' . number_format((float) $item->ppn_overpayment_added, 0, ',', '.'),
                'ppn_overpayment_used' => (float) $item->ppn_overpayment_used,
                'ppn_overpayment_used_formatted' => 'Rp ' . number_format((float) $item->ppn_overpayment_used, 0, ',', '.'),
                'nominal_paid' => (float) $item->nominal_paid,
                'nominal_paid_formatted' => 'Rp ' . number_format((float) $item->nominal_paid, 0, ',', '.'),
                'ntpn' => $item->ntpn ?: '-',
                'bank_display' => $bankDisplay,
                'payment_date_formatted' => $item->payment_date ? $item->payment_date->format('d M Y') : '-',
                'can_delete' => $canDelete,
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function getPeriodSummary(Request $request): JsonResponse
    {
        $this->authorizeOrFail(['MENU INDEX FA PENYETORAN PAJAK'], true);

        $validated = $request->validate([
            'tax_type' => ['required', 'string', Rule::in(TaxPayment::getAllowedTaxTypes())],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        TaxPayment::ensureTaxAccountsExist();

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $taxType = $validated['tax_type'];

        if ($taxType === TaxPayment::TAX_TYPE_PPN) {
            $summary = $this->calculatePpnSummaryForPeriod($year, $month);
        } else {
            $summary = $this->calculatePphSummaryForPeriod($taxType, $year, $month);
        }

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeOrFail(['CREATE INDEX FA PENYETORAN PAJAK'], true);

        $validated = $request->validate([
            'tax_type' => ['required', 'string', Rule::in(TaxPayment::getAllowedTaxTypes())],
            'tax_period_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tax_period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'payment_date' => ['required', 'date'],
            'cast_account_id' => ['nullable', 'integer', Rule::exists('cast_accounts', 'id')->where('status', CastAccount::CASH)],
            'ntpn' => ['nullable', 'string', 'max:50'],
            'ppn_keluaran' => ['nullable', 'numeric', 'min:0'],
            'ppn_masukan' => ['nullable', 'numeric', 'min:0'],
            'use_overpayment' => ['nullable', 'boolean'],
            'ppn_overpayment_used' => ['nullable', 'numeric', 'min:0'],
            'nominal_pph' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $taxType = $validated['tax_type'];
        $options = TaxPayment::getTaxOptions();
        $meta = $options[$taxType];
        $year = (int) $validated['tax_period_year'];
        $month = (int) $validated['tax_period_month'];
        $periodLabel = TaxPayment::formatPeriod($month, $year);
        $paymentDate = Carbon::parse($validated['payment_date'])->format('Y-m-d');
        $ntpn = isset($validated['ntpn']) ? trim((string) $validated['ntpn']) : null;
        if ($ntpn === '') {
            $ntpn = null;
        }
        $notes = isset($validated['notes']) ? trim((string) $validated['notes']) : null;

        $ppnKeluaran = 0.0;
        $ppnMasukan = 0.0;
        $ppnMasukanCredited = 0.0;
        $ppnOverpaymentAdded = 0.0;
        $ppnOverpaymentUsed = 0.0;
        $ppnStatus = null;
        $nominalPaid = 0.0;
        $useOverpayment = filter_var($validated['use_overpayment'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $requestedOverpaymentUsed = round((float) ($validated['ppn_overpayment_used'] ?? 0), 2);

        if ($taxType === TaxPayment::TAX_TYPE_PPN) {
            $ppnKeluaran = round((float) ($validated['ppn_keluaran'] ?? 0), 2);
            $ppnMasukan = round((float) ($validated['ppn_masukan'] ?? 0), 2);

            if ($ppnKeluaran <= 0 && $ppnMasukan <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nominal PPN Keluaran atau PPN Masukan harus lebih dari Rp 0.',
                ], 422);
            }

            if ($ppnKeluaran > $ppnMasukan) {
                $rawKurangBayar = round($ppnKeluaran - $ppnMasukan, 2);
                $ppnMasukanCredited = $ppnMasukan;
                $ppnStatus = TaxPayment::PPN_STATUS_KURANG_BAYAR;

                if ($useOverpayment) {
                    $availableOverpayment = TaxPayment::getAvailableOverpaymentBalance();
                    if ($availableOverpayment <= 0) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Saldo Lebih Bayar PPN (10703) tidak tersedia.',
                        ], 422);
                    }

                    $targetUse = $requestedOverpaymentUsed > 0
                        ? $requestedOverpaymentUsed
                        : min($rawKurangBayar, $availableOverpayment);

                    if ($targetUse > $availableOverpayment) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Nominal pemotongan melebihi Saldo Lebih Bayar PPN (10703) yang tersedia (Rp ' . number_format($availableOverpayment, 0, ',', '.') . ').',
                        ], 422);
                    }
                    if ($targetUse > $rawKurangBayar) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Nominal pemotongan tidak boleh melebihi nominal Kurang Bayar.',
                        ], 422);
                    }

                    $ppnOverpaymentUsed = round($targetUse, 2);
                }

                $nominalPaid = round($rawKurangBayar - $ppnOverpaymentUsed, 2);
            } elseif ($ppnMasukan > $ppnKeluaran) {
                // Lebih Bayar: tutup seluruh 10701 dan pindahkan selisih lebih bayar ke Debet 10703
                $ppnMasukanCredited = $ppnMasukan;
                $ppnOverpaymentAdded = round($ppnMasukan - $ppnKeluaran, 2);
                $nominalPaid = 0.0;
                $ppnStatus = TaxPayment::PPN_STATUS_LEBIH_BAYAR;
            } else {
                $ppnMasukanCredited = $ppnMasukan;
                $nominalPaid = 0.0;
                $ppnStatus = TaxPayment::PPN_STATUS_NIHIL;
            }
        } else {
            $nominalPaid = round((float) ($validated['nominal_pph'] ?? 0), 2);
            if ($nominalPaid <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nominal disetor untuk PPh harus lebih dari Rp 0.',
                ], 422);
            }
        }

        if ($nominalPaid > 0) {
            if (empty($validated['cast_account_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun sumber pembayaran wajib dipilih jika nominal disetor lebih dari Rp 0.',
                ], 422);
            }
            if (empty($ntpn)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor NTPN wajib diisi untuk penyetoran pajak.',
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            TaxPayment::ensureTaxAccountsExist();

            if ($taxType === TaxPayment::TAX_TYPE_PPN && $ppnOverpaymentUsed > 0) {
                // Re-verify 10703 balance inside transaction to avoid race condition
                $acct10703Lock = Account::where('code', TaxPayment::PPN_LEBIH_BAYAR_CODE)->lockForUpdate()->first();
                $freshBalance = $acct10703Lock ? TaxPayment::getAvailableOverpaymentBalance() : 0.0;
                if ($ppnOverpaymentUsed > $freshBalance) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Saldo Lebih Bayar PPN (10703) berubah dan tidak mencukupi.',
                    ], 422);
                }
            }

            $castAccount = null;
            if (!empty($validated['cast_account_id'])) {
                $castAccount = CastAccount::where('id', (int) $validated['cast_account_id'])
                    ->where('status', CastAccount::CASH)
                    ->lockForUpdate()
                    ->first();

                if (!$castAccount) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Rekening kas/bank sumber dana tidak ditemukan.',
                    ], 422);
                }
            }

            $taxPayment = TaxPayment::create([
                'tax_type' => $taxType,
                'tax_account_code' => $meta['code'],
                'tax_label' => $meta['label'],
                'tax_period_year' => $year,
                'tax_period_month' => $month,
                'payment_date' => $paymentDate,
                'cast_account_id' => $nominalPaid > 0 && $castAccount ? $castAccount->id : null,
                'ntpn' => $ntpn,
                'ppn_keluaran' => $ppnKeluaran,
                'ppn_masukan' => $ppnMasukan,
                'ppn_masukan_credited' => $ppnMasukanCredited,
                'ppn_overpayment_added' => $ppnOverpaymentAdded,
                'ppn_overpayment_used' => $ppnOverpaymentUsed,
                'ppn_status' => $ppnStatus,
                'nominal_paid' => $nominalPaid,
                'status' => TaxPayment::STATUS_POSTED,
                'notes' => $notes,
                'created_by' => backpack_user()?->id,
            ]);

            $ntpnText = $ntpn ? " (NTPN: {$ntpn})" : '';
            $primaryAccountId = null;

            if ($taxType === TaxPayment::TAX_TYPE_PPN) {
                $acctKeluaran = Account::where('code', TaxPayment::PPN_KELUARAN_CODE)->firstOrFail();
                $acctMasukan = Account::where('code', TaxPayment::PPN_MASUKAN_CODE)->firstOrFail();
                $acctLebihBayar = Account::where('code', TaxPayment::PPN_LEBIH_BAYAR_CODE)->firstOrFail();
                $primaryAccountId = $acctKeluaran->id;

                if ($ppnKeluaran > 0) {
                    CustomHelper::insertJournalEntry([
                        'account_id' => $acctKeluaran->id,
                        'reference_type' => TaxPayment::class,
                        'reference_id' => $taxPayment->id,
                        'description' => "Penutupan PPN Keluaran Masa {$periodLabel}{$ntpnText}",
                        'date' => $paymentDate,
                        'debit' => 0,
                        'credit' => $ppnKeluaran,
                    ]);
                }

                if ($ppnOverpaymentAdded > 0) {
                    CustomHelper::insertJournalEntry([
                        'account_id' => $acctLebihBayar->id,
                        'reference_type' => TaxPayment::class,
                        'reference_id' => $taxPayment->id,
                        'description' => "Saldo Lebih Bayar PPN Masa {$periodLabel}",
                        'date' => $paymentDate,
                        'debit' => $ppnOverpaymentAdded,
                        'credit' => 0,
                    ]);
                }

                if ($ppnMasukanCredited > 0) {
                    CustomHelper::insertJournalEntry([
                        'account_id' => $acctMasukan->id,
                        'reference_type' => TaxPayment::class,
                        'reference_id' => $taxPayment->id,
                        'description' => "Penutupan / Kredit PPN Masukan Masa {$periodLabel}{$ntpnText}",
                        'date' => $paymentDate,
                        'debit' => 0,
                        'credit' => $ppnMasukanCredited,
                    ]);
                }

                if ($ppnOverpaymentUsed > 0) {
                    CustomHelper::insertJournalEntry([
                        'account_id' => $acctLebihBayar->id,
                        'reference_type' => TaxPayment::class,
                        'reference_id' => $taxPayment->id,
                        'description' => "Pemakaian Saldo Lebih Bayar PPN untuk Masa {$periodLabel}{$ntpnText}",
                        'date' => $paymentDate,
                        'debit' => 0,
                        'credit' => $ppnOverpaymentUsed,
                    ]);
                }
            } else {
                $acctPph = Account::where('code', $meta['code'])->firstOrFail();
                $primaryAccountId = $acctPph->id;

                CustomHelper::insertJournalEntry([
                    'account_id' => $acctPph->id,
                    'reference_type' => TaxPayment::class,
                    'reference_id' => $taxPayment->id,
                    'description' => "Penyetoran {$meta['label']} Masa {$periodLabel}{$ntpnText}",
                    'date' => $paymentDate,
                    'debit' => $nominalPaid,
                    'credit' => 0,
                ]);
            }

            if ($nominalPaid > 0 && $castAccount) {
                $saldoBefore = (float) ($castAccount->total_saldo ?? 0);
                $saldoAfter = round($saldoBefore - $nominalPaid, 2);

                $desc = "Penyetoran {$meta['short_label']} Masa {$periodLabel}{$ntpnText}";

                $accountTransaction = new AccountTransaction();
                $accountTransaction->cast_account_id = $castAccount->id;
                $accountTransaction->account_id = $primaryAccountId;
                $accountTransaction->reference_type = TaxPayment::class;
                $accountTransaction->reference_id = $taxPayment->id;
                $accountTransaction->date_transaction = $paymentDate;
                $accountTransaction->nominal_transaction = $nominalPaid;
                $accountTransaction->total_saldo_before = $saldoBefore;
                $accountTransaction->total_saldo_after = $saldoAfter;
                $accountTransaction->status = CastAccount::OUT;
                $accountTransaction->is_first = 0;
                $accountTransaction->description = $desc;
                $accountTransaction->save();

                $castAccount->total_saldo = $saldoAfter;
                $castAccount->save();

                if ($castAccount->account_id) {
                    CustomHelper::insertJournalEntry([
                        'account_id' => $castAccount->account_id,
                        'reference_type' => TaxPayment::class,
                        'reference_id' => $taxPayment->id,
                        'description' => $desc,
                        'date' => $paymentDate,
                        'debit' => 0,
                        'credit' => $nominalPaid,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Penyetoran pajak berhasil disimpan dan terjurnal otomatis ke Buku Besar.',
                'data' => [
                    'id' => $taxPayment->id,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan penyetoran pajak', [
                'error' => $e->getMessage(),
                'user_id' => backpack_user()?->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses penyetoran pajak. Silakan coba lagi.',
            ], 500);
        }
    }

    public function detailJournal(int $id): JsonResponse
    {
        $this->authorizeOrFail(['MENU INDEX FA PENYETORAN PAJAK'], true);

        $payment = TaxPayment::with(['cast_account', 'journal_entries.account'])->find($id);
        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Data penyetoran pajak tidak ditemukan.',
            ], 404);
        }

        $entries = $payment->journal_entries->map(function (JournalEntry $entry) use ($payment) {
            $code = $entry->account?->code ?? '-';
            $debit = (float) $entry->debit;
            $credit = (float) $entry->credit;

            if (
                $payment->tax_type === TaxPayment::TAX_TYPE_PPN
                && $code === TaxPayment::PPN_KELUARAN_CODE
                && $debit == 0.0
                && $credit > 0.0
            ) {
                $debit = $credit;
                $credit = 0.0;
            }

            return [
                'code' => $code,
                'name' => $entry->account?->name ?? '-',
                'description' => $entry->description ?? '',
                'debit' => $debit,
                'credit' => $credit,
            ];
        })->values();

        $totalDebit = round($entries->sum('debit'), 2);
        $totalCredit = round($entries->sum('credit'), 2);

        $bankName = $payment->cast_account
            ? trim(($payment->cast_account->bank_name ? $payment->cast_account->bank_name . ' - ' : '') . $payment->cast_account->name)
            : '-';

        if ($payment->tax_type === TaxPayment::TAX_TYPE_PPN) {
            $keluaranFmt = 'Rp ' . number_format($payment->ppn_keluaran, 0, ',', '.');
            $creditedFmt = 'Rp ' . number_format($payment->ppn_masukan_credited, 0, ',', '.');
            $paidFmt = 'Rp ' . number_format($payment->nominal_paid, 0, ',', '.');
            $addedFmt = 'Rp ' . number_format((float) $payment->ppn_overpayment_added, 0, ',', '.');
            $usedFmt = 'Rp ' . number_format((float) $payment->ppn_overpayment_used, 0, ',', '.');

            if ($payment->ppn_status === TaxPayment::PPN_STATUS_LEBIH_BAYAR) {
                if ((float) $payment->ppn_overpayment_added > 0) {
                    $mechanismNote = "Mekanisme Jurnal PPN (Lebih Bayar ke Akun 10703): Sistem menutup PPN Keluaran (20301) di posisi Debet sebesar {$keluaranFmt}, mencatat saldo Lebih Bayar sebesar {$addedFmt} di posisi Debet akun Lebih Bayar PPN (10703), dan mengkreditkan seluruh PPN Masukan (10701) sebesar {$creditedFmt}. Tidak ada pengeluaran kas/bank (Rp 0), dan saldo {$addedFmt} di 10703 siap dipotongkan di masa berikutnya.";
                } else {
                    $sisaLebihBayar = max(0, $payment->ppn_masukan - $payment->ppn_masukan_credited);
                    $sisaFmt = 'Rp ' . number_format($sisaLebihBayar, 0, ',', '.');
                    $mechanismNote = "Mekanisme Jurnal PPN (Lebih Bayar / Kompensasi): Sistem menutup saldo PPN Keluaran (20301) di posisi Debet sebesar {$keluaranFmt} dan mengkreditkan PPN Masukan (10701) sebesar {$creditedFmt}. Tidak ada pengeluaran kas/bank (Rp 0), dan sisa Lebih Bayar sebesar {$sisaFmt} tetap tercatat di akun 10701 untuk kompensasi masa berikutnya.";
                }
            } elseif ($payment->ppn_status === TaxPayment::PPN_STATUS_NIHIL) {
                $mechanismNote = "Mekanisme Jurnal PPN (Nihil): Sistem menutup saldo PPN Keluaran (20301) di posisi Debet sebesar {$keluaranFmt} dan mengkreditkan PPN Masukan (10701) sebesar {$creditedFmt} tanpa pengeluaran kas/bank.";
            } else {
                if ((float) $payment->ppn_overpayment_used > 0) {
                    $mechanismNote = "Mekanisme Jurnal PPN (Dipotong Saldo Lebih Bayar 10703): Sistem menutup PPN Keluaran (20301) di posisi Debet sebesar {$keluaranFmt}, mengkreditkan PPN Masukan (10701) sebesar {$creditedFmt}, memotong Saldo Lebih Bayar PPN (10703) di posisi Kredit sebesar {$usedFmt}, dan mengurangi saldo {$bankName} sebesar sisa kurang bayar {$paidFmt}.";
                } else {
                    $mechanismNote = "Mekanisme Jurnal PPN: Sistem otomatis menutup saldo PPN Keluaran (20301) di posisi Debet sebesar {$keluaranFmt}, mengkreditkan saldo PPN Masukan (10701) sebesar {$creditedFmt}, dan mengurangi saldo {$bankName} sebesar selisih kurang bayar {$paidFmt}.";
                }
            }
        } else {
            $paidFmt = 'Rp ' . number_format($payment->nominal_paid, 0, ',', '.');
            $mechanismNote = "Mekanisme Jurnal PPh: Karena PPh tidak menggunakan kredit pajak masukan, sistem langsung mendebet akun {$payment->tax_label} dan mengkreditkan akun {$bankName} sebesar {$paidFmt}.";
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $payment->id,
                'status' => $payment->status,
                'period_label' => $payment->period_label,
                'tax_type' => $payment->tax_type,
                'tax_label' => $payment->tax_label,
                'ntpn' => $payment->ntpn ?? '-',
                'payment_date' => $payment->payment_date ? $payment->payment_date->format('d M Y') : '-',
                'bank_name' => $bankName,
                'ppn_status' => $payment->ppn_status,
                'notes' => $payment->notes,
                'entries' => $entries,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'mechanism_note' => $mechanismNote,
            ],
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->authorizeOrFail(['DELETE INDEX FA PENYETORAN PAJAK'], true);

        $payment = TaxPayment::find($id);
        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Data penyetoran pajak tidak ditemukan.',
            ], 404);
        }

        if ((float) $payment->ppn_overpayment_added > 0) {
            $availableOverpayment = TaxPayment::getAvailableOverpaymentBalance();
            if ($availableOverpayment < (float) $payment->ppn_overpayment_added) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menghapus data Lebih Bayar ini karena saldo 10703 sudah terpakai untuk memotong pembayaran PPN berikutnya. Hapus transaksi pemakai saldo 10703 terlebih dahulu.',
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $accountTransaction = AccountTransaction::where('reference_type', TaxPayment::class)
                ->where('reference_id', $payment->id)
                ->first();

            if ($accountTransaction) {
                $castAccount = CastAccount::where('id', $accountTransaction->cast_account_id)
                    ->lockForUpdate()
                    ->first();

                if ($castAccount) {
                    $castAccount->total_saldo = round((float) $castAccount->total_saldo + (float) $accountTransaction->nominal_transaction, 2);
                    $castAccount->save();
                }

                $accountTransaction->delete();
            }

            JournalEntry::where('reference_type', TaxPayment::class)
                ->where('reference_id', $payment->id)
                ->delete();

            $payment->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data penyetoran pajak beserta jurnal dan mutasi kas berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menghapus penyetoran pajak', [
                'id' => $id,
                'error' => $e->getMessage(),
                'user_id' => backpack_user()?->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data penyetoran pajak.',
            ], 500);
        }
    }
}
