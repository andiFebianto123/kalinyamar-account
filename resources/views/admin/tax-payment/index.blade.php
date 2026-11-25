@extends(backpack_view('blank'))

@php
    $breadcrumbs = [
        'FA' => backpack_url('fa/voucher'),
        'Penyetoran Pajak' => false,
    ];
@endphp

@push('after_styles')
@basset('https://cdn.datatables.net/1.13.1/css/dataTables.bootstrap5.min.css')
@basset('https://cdn.datatables.net/responsive/2.4.0/css/responsive.dataTables.min.css')
<style>
    .tax-page-wrap {
        width: 100%;
        padding-bottom: 2rem;
    }
    .tax-card {
        background: #ffffff;
        border: 1px solid #e6ebf1;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .tax-header-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #2563eb;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .tax-stat-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #64748b;
    }
    .tax-stat-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .tax-stat-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }
    .tax-stat-icon.blue {
        background: #eff6ff;
        color: #2563eb;
    }
    .tax-stat-icon.green {
        background: #ecfdf5;
        color: #10b981;
    }
    .tax-period-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 600;
        background: #fefce8;
        color: #a16207;
        border: 1px solid #fde68a;
    }
    .tax-ppn-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.86rem;
        margin-bottom: 4px;
    }
    .tax-ppn-divider {
        border-top: 1px solid #e2e8f0;
        margin: 8px 0;
    }
    .tax-badge-ppn {
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #bfdbfe;
        font-weight: 700;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 7px;
        display: inline-block;
    }
    .tax-badge-pph-expense {
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #fed7aa;
        font-weight: 700;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 7px;
        display: inline-block;
    }
    .tax-badge-pph-liability {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        font-weight: 700;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 7px;
        display: inline-block;
    }
    .tax-table thead th {
        background: #f8fafc;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 16px;
        white-space: nowrap;
    }
    .tax-table tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: #0f172a;
    }
    .tax-modal-header-dark {
        background: #0f172a;
        color: #ffffff;
        border-top-left-radius: calc(0.75rem - 1px);
        border-top-right-radius: calc(0.75rem - 1px);
        padding: 1.1rem 1.4rem;
    }
    .tax-modal-header-dark .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }
    .tax-calc-box {
        background: #f8fafc;
        border: 1px solid #dbeafe;
        border-radius: 12px;
        padding: 1rem;
    }
    .tax-calc-subcard {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.85rem;
        height: 100%;
    }
    .tax-net-card {
        border-radius: 10px;
        padding: 0.85rem 1rem;
        height: 100%;
        color: #ffffff;
        display: flex;
        flex-direction: column;
        justify-content: center;
        transition: background-color 0.2s ease;
    }
    .tax-net-card.kurang-bayar {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
    }
    .tax-net-card.lebih-bayar {
        background: linear-gradient(135deg, #059669, #047857);
    }
    .tax-net-card.nihil {
        background: linear-gradient(135deg, #475569, #334155);
    }
    .tax-journal-note {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        padding: 0.85rem 1rem;
        font-size: 0.85rem;
        color: #1e3a8a;
    }
    .tax-meta-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 1rem;
    }
    .tax-toast-container {
        position: fixed;
        top: 1.25rem;
        right: 1.25rem;
        z-index: 1085;
        max-width: 420px;
    }
    #taxPaymentTable_wrapper .dataTables_filter input {
        border-radius: 8px;
    }
    #taxPaymentTable_wrapper .dataTables_length select {
        border-radius: 8px;
    }
    #taxPaymentTable_wrapper .dataTables_paginate {
        display: flex;
        justify-content: flex-start;
    }
</style>
@endpush

@section('header')
    <section class="header-operation container-fluid animated fadeIn d-flex mb-2 align-items-baseline d-print-none mt-3" bp-section="page-header">
        <h1 class="text-capitalize mb-0" bp-section="page-heading">Penyetoran Pajak</h1>
        <p class="ms-2 ml-2 mb-0 text-muted" bp-section="page-subheading">Monitoring dan pencatatan penyetoran PPN serta PPh ke Kas Negara</p>
    </section>
    @if (backpack_theme_config('breadcrumbs') && isset($breadcrumbs) && is_array($breadcrumbs) && count($breadcrumbs))
        <nav aria-label="breadcrumb" class="mb-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <ol class="breadcrumb bg-transparent p-0 mx-3 d-flex mb-0">
                    @foreach ($breadcrumbs as $label => $link)
                        @if ($link)
                            <li class="breadcrumb-item text-capitalize"><a href="{{ $link }}">{{ $label }}</a></li>
                        @else
                            <li class="breadcrumb-item text-capitalize active" aria-current="page">{{ $label }}</li>
                        @endif
                    @endforeach
                </ol>
            </div>
        </nav>
    @endif
@endsection

@section('content')
<div class="tax-page-wrap mt-2">
    <div id="taxToastContainer" class="tax-toast-container"></div>

    {{-- Top Header Card --}}
    <div class="tax-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="tax-header-icon">
                    <i class="la la-file-invoice-dollar"></i>
                </div>
                <div>
                    <h4 class="mb-1 fw-bold text-dark">Riwayat Pembayaran Pajak</h4>
                    <div class="text-muted small">Monitoring dan pencatatan penyetoran PPN serta PPh ke Kas Negara</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form method="GET" action="{{ backpack_url('fa/tax-payment') }}" class="d-flex align-items-center gap-2">
                    <select name="year" class="form-select form-select-sm" style="min-width: 130px;" onchange="this.form.submit()">
                        <option value="all" {{ $selectedYear === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                        @foreach($years as $yr)
                            <option value="{{ $yr }}" {{ (string)$selectedYear === (string)$yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>
                @if($canCreate)
                <button type="button" class="btn btn-primary fw-semibold px-3 py-2" id="btnOpenBayarPajak" style="border-radius: 10px;">
                    <i class="la la-plus me-1"></i> Bayar Pajak Baru
                </button>
                @endif
            </div>
        </div>
    </div>

    {{-- 3 Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="tax-card p-4 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="tax-stat-label">
                        Total Pajak Disetor {{ $selectedYear === 'all' ? '(Semua)' : 'Tahun ' . $selectedYear }}
                    </div>
                    <div class="tax-stat-icon blue">
                        <i class="la la-dollar-sign"></i>
                    </div>
                </div>
                <div>
                    <div class="tax-stat-value mb-1">
                        Rp {{ number_format($totalPaidYear, 0, ',', '.') }}
                    </div>
                    <div class="small fw-semibold text-success">Akumulasi setoran NTPN tervalidasi</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="tax-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="tax-stat-label">Posisi Saldo PPN Berjalan</div>
                    <span class="tax-period-pill">Masa {{ $currentPpnSummary['period_label'] }}</span>
                </div>
                <div class="tax-ppn-row">
                    <span class="text-muted">PPN Keluaran ({{ $currentPpnSummary['ppn_keluaran_code'] }}):</span>
                    <span class="fw-bold text-danger">Rp {{ number_format($currentPpnSummary['ppn_keluaran'], 0, ',', '.') }}</span>
                </div>
                <div class="tax-ppn-row">
                    <span class="text-muted">PPN Masukan ({{ $currentPpnSummary['ppn_masukan_code'] }}):</span>
                    <span class="fw-bold text-success">Rp {{ number_format($currentPpnSummary['ppn_masukan'], 0, ',', '.') }}</span>
                </div>
                <div class="tax-ppn-divider"></div>
                @if($currentPpnSummary['ppn_status'] === 'LEBIH_BAYAR')
                    <div class="tax-ppn-row">
                        <span class="fw-bold text-dark">Estimasi Lebih Bayar:</span>
                        <span class="fw-bold text-success">Rp {{ number_format($currentPpnSummary['lebih_bayar'], 0, ',', '.') }}</span>
                    </div>
                @else
                    <div class="tax-ppn-row">
                        <span class="fw-bold text-dark">Estimasi Kurang Bayar:</span>
                        <span class="fw-bold text-primary">Rp {{ number_format($currentPpnSummary['kurang_bayar'], 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="tax-ppn-divider"></div>
                <div class="tax-ppn-row mb-0">
                    <span class="text-muted fw-semibold">Saldo Lebih Bayar (10703):</span>
                    <span class="fw-bold {{ $availableOverpayment > 0 ? 'text-success' : 'text-secondary' }}">
                        Rp {{ number_format($availableOverpayment, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="tax-card p-4 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="tax-stat-label">Total Transaksi Setoran</div>
                    <div class="tax-stat-icon green">
                        <i class="la la-check-circle"></i>
                    </div>
                </div>
                <div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="tax-stat-value">{{ $totalTransactions }}</span>
                        <span class="text-muted fw-semibold">Transaksi Lunas</span>
                    </div>
                    <div class="small text-muted">Otomatis terjurnal ke Buku Besar</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Log Transaksi Pajak Terbayar --}}
    <div class="tax-card overflow-hidden">
        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-1 fw-bold text-dark">Log Transaksi Pajak Terbayar</h5>
                <div class="small text-muted">Klik tombol "Detail Jurnal" pada setiap baris untuk melihat posting buku besar</div>
            </div>
            <span id="taxCountBadge" class="badge bg-light text-secondary border px-3 py-2 fw-semibold" style="border-radius: 999px;">
                {{ $totalTransactions }} Catatan Setoran
            </span>
        </div>

        <div class="p-3">
            <div class="table-responsive">
                <table id="taxPaymentTable" class="table tax-table mb-0 w-100">
                    <thead>
                        <tr>
                            <th>Masa Pajak</th>
                            <th>Jenis Pajak</th>
                            <th>Nominal Disetor</th>
                            <th>NTPN &amp; Sumber Dana</th>
                            <th>Tanggal Bayar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('after_scripts')

{{-- Modal: Formulir Penyetoran Pajak Baru --}}
@if($canCreate)
<div class="modal fade" id="modalBayarPajak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
            <div class="tax-modal-header-dark d-flex justify-content-between align-items-start">
                <div>
                    <h5 class="modal-title fw-bold mb-1">Formulir Penyetoran Pajak Baru</h5>
                    <div class="small text-white-50">Kalkulasi otomatis saldo COA dan pencatatan NTPN Kas Negara</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formBayarPajak" novalidate>
                <div class="modal-body p-4">
                    <div id="formTaxError" class="alert alert-danger d-none py-2 px-3 small mb-3" role="alert"></div>

                    {{-- Jenis Pajak --}}
                    <div class="mb-3">
                        <label for="inputJenisPajak" class="form-label small fw-bold text-uppercase text-muted">Jenis Pajak yang Disetor</label>
                        <select id="inputJenisPajak" name="tax_type" class="form-select" required>
                            <option value="PPN" selected>PPN (Pajak Pertambahan Nilai)</option>
                            <optgroup label="──────────────── Beban Pajak (503xx) ────────────────">
                                <option value="50304">50304 • PPH 21</option>
                                <option value="50305">50305 • PPH 25/29</option>
                                <option value="50306">50306 • PPh (Omzet)</option>
                            </optgroup>
                            <optgroup label="──────────────── Hutang Pajak (203xx) ────────────────">
                                <option value="20302">20302 • Hutang PPh 21</option>
                                <option value="20303">20303 • Hutang PPh Badan</option>
                                <option value="20304">20304 • Hutang PPh Unifikasi (PPh 23 / 4(2))</option>
                            </optgroup>
                        </select>
                    </div>

                    {{-- Masa Pajak & Sumber Dana & Tanggal Bayar --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="inputMasaBulan" class="form-label small fw-bold text-uppercase text-muted">Masa Pajak (Bulan)</label>
                            <select id="inputMasaBulan" name="tax_period_month" class="form-select" required>
                                @foreach($months as $mNum => $mName)
                                    <option value="{{ $mNum }}" {{ $mNum === $currentMonth ? 'selected' : '' }}>{{ $mName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="inputMasaTahun" class="form-label small fw-bold text-uppercase text-muted">Tahun</label>
                            <select id="inputMasaTahun" name="tax_period_year" class="form-select" required>
                                @foreach($years as $yr)
                                    <option value="{{ $yr }}" {{ (int)$yr === (int)$currentYear ? 'selected' : '' }}>{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="inputTanggalBayar" class="form-label small fw-bold text-uppercase text-muted">Tanggal Bayar / Posting</label>
                            <input type="date" id="inputTanggalBayar" name="payment_date" class="form-control" value="{{ $todayDate }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inputSumberDana" class="form-label small fw-bold text-uppercase text-muted">Akun Sumber Pembayaran</label>
                        <select id="inputSumberDana" name="cast_account_id" class="form-select">
                            <option value="">-- Pilih Rekening Kas / Bank --</option>
                            @foreach($castAccounts as $acct)
                                <option value="{{ $acct->id }}">
                                    {{ trim(($acct->bank_name ? $acct->bank_name . ' - ' : '') . $acct->name) }} (Saldo: Rp {{ number_format((float)$acct->total_saldo, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        <div id="sumberDanaHint" class="form-text d-none text-success">
                            Tidak ada pengeluaran kas (Rp 0) untuk status PPN Lebih Bayar / Nihil, rekening sumber dana bersifat opsional.
                        </div>
                    </div>

                    {{-- Panel Kalkulasi PPN --}}
                    <div id="panelKalkulasiPpn" class="tax-calc-box mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="small fw-bold text-primary text-uppercase">
                                Kalkulasi Otomatis PPN (COA) — <span id="ppnPeriodBadge">{{ $currentPpnSummary['period_label'] }}</span>
                            </div>
                            <span id="ppnLoadingBadge" class="badge bg-white text-primary border border-primary-subtle fw-semibold">
                                Data diambil otomatis dari akun 20301 &amp; 10701
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="tax-calc-subcard">
                                    <div class="small fw-bold text-muted mb-2">PPN KELUARAN (20301)</div>
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white fw-bold text-danger">Rp</span>
                                        <input type="number" step="0.01" min="0" id="inputPpnKeluaran" name="ppn_keluaran" class="form-control fw-bold text-danger" value="0">
                                    </div>
                                    <div id="ppnKeluaranMeta" class="small text-muted">Pajak dipungut (Kredit)</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="tax-calc-subcard">
                                    <div class="small fw-bold text-muted mb-2">PPN MASUKAN (10701)</div>
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white fw-bold text-success">Rp</span>
                                        <input type="number" step="0.01" min="0" id="inputPpnMasukan" name="ppn_masukan" class="form-control fw-bold text-success" value="0">
                                    </div>
                                    <div id="ppnMasukanMeta" class="small text-muted">Kredit pajak (Debet)</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div id="ppnNetCard" class="tax-net-card kurang-bayar">
                                    <div id="ppnNetTitle" class="small fw-bold text-uppercase opacity-75">PPN Kurang Bayar</div>
                                    <div id="ppnNetAmount" class="fs-4 fw-bold my-1">Rp 0</div>
                                    <div id="ppnNetSubtitle" class="small opacity-75">Wajib disetor ke Negara</div>
                                </div>
                            </div>
                        </div>

                        {{-- Kompensasi Saldo Lebih Bayar (10703) --}}
                        <div id="ppnOverpaymentBox" class="mt-3 p-3 bg-white border border-success-subtle rounded-3 d-none">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="inputUseOverpayment" name="use_overpayment" value="1">
                                    <label class="form-check-label fw-semibold text-dark small" for="inputUseOverpayment">
                                        Potong dari Saldo Lebih Bayar PPN (10703)
                                    </label>
                                    <div class="small text-muted">
                                        Saldo tersedia: <span id="ppnAvailableOverpaymentText" class="fw-bold text-success">Rp 0</span>
                                    </div>
                                </div>
                                <div id="ppnOverpaymentAmountWrap" class="d-none" style="min-width: 220px;">
                                    <label for="inputOverpaymentUsed" class="form-label small fw-bold text-muted mb-1">Nominal Dipotong (10703)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white fw-bold text-success">Rp</span>
                                        <input type="number" step="0.01" min="0" id="inputOverpaymentUsed" name="ppn_overpayment_used" class="form-control fw-bold text-success" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Panel Kalkulasi PPh --}}
                    <div id="panelKalkulasiPph" class="tax-calc-box mb-3 d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <div id="pphPanelHeading" class="small fw-bold text-dark text-uppercase">Penyetoran PPh</div>
                                <div class="small text-muted">Pelunasan langsung pajak sesuai akun COA terpilih</div>
                            </div>
                            <span id="pphCoaBadge" class="badge bg-white text-dark border fw-semibold">COA: -</span>
                        </div>
                        <div class="row g-3 align-items-center">
                            <div class="col-md-6">
                                <div class="tax-calc-subcard">
                                    <div class="small text-muted fw-semibold mb-1">Saldo Tercatat (<span id="pphPeriodBadge">-</span>)</div>
                                    <div id="pphRecordedBalance" class="fs-5 fw-bold text-dark">Rp 0</div>
                                    <div id="pphEntryMeta" class="small text-muted mt-1">0 transaksi jurnal pada masa terpilih</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="inputNominalPph" class="form-label small fw-bold text-muted mb-1">Nominal Disetor (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white fw-bold">Rp</span>
                                    <input type="number" step="0.01" min="0" id="inputNominalPph" name="nominal_pph" class="form-control fw-bold" value="0">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- NTPN --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="inputNtpn" class="form-label small fw-bold text-uppercase text-muted mb-0">
                                Nomor Transaksi Penerimaan Negara (NTPN) <span id="ntpnRequiredMark" class="text-danger">*</span>
                            </label>
                        </div>
                        <input type="text" id="inputNtpn" name="ntpn" class="form-control" maxlength="50" placeholder="Masukkan 16 digit NTPN dari Bukti Penerimaan Negara...">
                        <div class="form-text">Contoh format: 16 karakter alfanumerik (misal: 8492-KLMN-9012-3456).</div>
                    </div>

                    {{-- Catatan --}}
                    <div class="mb-1">
                        <label for="inputNotes" class="form-label small fw-bold text-uppercase text-muted">Catatan (Opsional)</label>
                        <input type="text" id="inputNotes" name="notes" class="form-control" maxlength="500" placeholder="Catatan tambahan penyetoran pajak...">
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitBayarPajak" class="btn btn-primary fw-semibold px-4">
                        Proses &amp; Simpan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal: Detail Jurnal Otomatis --}}
<div class="modal fade" id="modalDetailJurnal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
            <div class="tax-modal-header-dark d-flex justify-content-between align-items-start">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h5 class="modal-title fw-bold mb-0">Detail Jurnal Otomatis</h5>
                        <span id="djStatusBadge" class="badge bg-success">POSTED</span>
                    </div>
                    <div class="small text-white-50">Rincian pencatatan otomatis ke Buku Besar (General Ledger)</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="tax-meta-box h-100">
                            <div class="small text-muted">Masa Pajak</div>
                            <div id="djPeriod" class="fw-bold text-dark mt-1">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="tax-meta-box h-100">
                            <div class="small text-muted">Jenis Pajak</div>
                            <div id="djTaxLabel" class="fw-bold text-dark mt-1">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="tax-meta-box h-100">
                            <div class="small text-muted">Nomor NTPN</div>
                            <div id="djNtpn" class="fw-bold text-dark mt-1 text-break">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="tax-meta-box h-100">
                            <div class="small text-muted">Tanggal Posting</div>
                            <div id="djDate" class="fw-bold text-dark mt-1">-</div>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-2">Entri Jurnal Buku Besar</h6>
                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 py-2 small text-muted">Kode COA</th>
                                <th class="px-3 py-2 small text-muted">Nama Akun</th>
                                <th class="px-3 py-2 small text-muted text-end">Debet</th>
                                <th class="px-3 py-2 small text-muted text-end">Kredit</th>
                            </tr>
                        </thead>
                        <tbody id="djTableBody"></tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="px-3 py-2 text-end">Total Balance</td>
                                <td id="djTotalDebit" class="px-3 py-2 text-end">Rp 0</td>
                                <td id="djTotalCredit" class="px-3 py-2 text-end">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div id="djMechanismNote" class="tax-journal-note"></div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup Rincian</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Konfirmasi Hapus --}}
@if($canDelete)
<div class="modal fade" id="modalDeleteTaxPayment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">Hapus Penyetoran Pajak</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2">Anda yakin ingin menghapus catatan penyetoran pajak berikut?</p>
                <div id="deleteTaxLabel" class="fw-bold text-dark p-2 bg-light rounded border mb-2"></div>
                <p class="small text-muted mb-0">Tindakan ini akan membatalkan entri jurnal terkait dan mengembalikan saldo rekening kas/bank.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btnConfirmDeleteTax" class="btn btn-danger fw-semibold">Ya, Hapus</button>
            </div>
        </div>
    </div>
</div>
@endif
@basset('https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js')
@basset('https://cdn.datatables.net/1.13.1/js/dataTables.bootstrap5.min.js')
@basset('https://cdn.datatables.net/responsive/2.4.0/js/dataTables.responsive.min.js')
<script>
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const selectedYear = @json($selectedYear);
    const routes = {
        datatable: @json(backpack_url('fa/tax-payment/datatable')),
        periodSummary: @json(backpack_url('fa/tax-payment/period-summary')),
        store: @json(backpack_url('fa/tax-payment/store')),
        detailBase: @json(backpack_url('fa/tax-payment')),
    };

    function formatRupiah(value) {
        const num = Number(value) || 0;
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function showToast(message, type) {
        const container = document.getElementById('taxToastContainer');
        if (!container) return;

        const alertEl = document.createElement('div');
        alertEl.className = 'alert alert-' + (type === 'error' ? 'danger' : 'success') + ' shadow-sm d-flex align-items-center justify-content-between gap-2 mb-2';
        alertEl.setAttribute('role', 'alert');

        const textSpan = document.createElement('span');
        textSpan.textContent = message;
        alertEl.appendChild(textSpan);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.addEventListener('click', function () {
            alertEl.remove();
        });
        alertEl.appendChild(closeBtn);

        container.appendChild(alertEl);
        setTimeout(function () {
            if (alertEl.parentNode) {
                alertEl.remove();
            }
        }, 4500);
    }

    // ==========================
    // Modal: Bayar Pajak Baru
    // ==========================
    const modalBayarEl = document.getElementById('modalBayarPajak');
    const btnOpenBayar = document.getElementById('btnOpenBayarPajak');
    const formBayar = document.getElementById('formBayarPajak');
    const selectJenis = document.getElementById('inputJenisPajak');
    const selectBulan = document.getElementById('inputMasaBulan');
    const selectTahun = document.getElementById('inputMasaTahun');
    const inputTanggal = document.getElementById('inputTanggalBayar');
    const selectSumberDana = document.getElementById('inputSumberDana');
    const sumberDanaHint = document.getElementById('sumberDanaHint');
    const inputNtpn = document.getElementById('inputNtpn');
    const ntpnRequiredMark = document.getElementById('ntpnRequiredMark');
    const inputNotes = document.getElementById('inputNotes');
    const formError = document.getElementById('formTaxError');
    const btnSubmit = document.getElementById('btnSubmitBayarPajak');

    const panelPpn = document.getElementById('panelKalkulasiPpn');
    const panelPph = document.getElementById('panelKalkulasiPph');
    const ppnPeriodBadge = document.getElementById('ppnPeriodBadge');
    const ppnLoadingBadge = document.getElementById('ppnLoadingBadge');
    const inputPpnKeluaran = document.getElementById('inputPpnKeluaran');
    const inputPpnMasukan = document.getElementById('inputPpnMasukan');
    const ppnKeluaranMeta = document.getElementById('ppnKeluaranMeta');
    const ppnMasukanMeta = document.getElementById('ppnMasukanMeta');
    const ppnNetCard = document.getElementById('ppnNetCard');
    const ppnNetTitle = document.getElementById('ppnNetTitle');
    const ppnNetAmount = document.getElementById('ppnNetAmount');
    const ppnNetSubtitle = document.getElementById('ppnNetSubtitle');
    const ppnOverpaymentBox = document.getElementById('ppnOverpaymentBox');
    const inputUseOverpayment = document.getElementById('inputUseOverpayment');
    const ppnAvailableOverpaymentText = document.getElementById('ppnAvailableOverpaymentText');
    const ppnOverpaymentAmountWrap = document.getElementById('ppnOverpaymentAmountWrap');
    const inputOverpaymentUsed = document.getElementById('inputOverpaymentUsed');

    let currentAvailableOverpayment = Number(@json($availableOverpayment)) || 0;

    const pphPanelHeading = document.getElementById('pphPanelHeading');
    const pphCoaBadge = document.getElementById('pphCoaBadge');
    const pphPeriodBadge = document.getElementById('pphPeriodBadge');
    const pphRecordedBalance = document.getElementById('pphRecordedBalance');
    const pphEntryMeta = document.getElementById('pphEntryMeta');
    const inputNominalPph = document.getElementById('inputNominalPph');

    let activeFetchController = null;

    function clearFormError() {
        if (!formError) return;
        formError.textContent = '';
        formError.classList.add('d-none');
    }

    function showFormError(msg) {
        if (!formError) return;
        formError.textContent = msg;
        formError.classList.remove('d-none');
    }

    function updatePpnLiveCard(autoFillOverpayment) {
        if (!inputPpnKeluaran || !inputPpnMasukan || !ppnNetCard) return;

        const keluaran = Math.max(0, Number(inputPpnKeluaran.value) || 0);
        const masukan = Math.max(0, Number(inputPpnMasukan.value) || 0);

        ppnNetCard.classList.remove('kurang-bayar', 'lebih-bayar', 'nihil');

        if (keluaran > masukan) {
            const rawKurangBayar = keluaran - masukan;
            const maxUsable = Math.min(rawKurangBayar, currentAvailableOverpayment);

            if (ppnOverpaymentBox && ppnAvailableOverpaymentText) {
                ppnAvailableOverpaymentText.textContent = formatRupiah(currentAvailableOverpayment);
                ppnOverpaymentBox.classList.toggle('d-none', currentAvailableOverpayment <= 0);
            }

            let usedOverpayment = 0;
            if (currentAvailableOverpayment > 0 && inputUseOverpayment && inputUseOverpayment.checked) {
                if (ppnOverpaymentAmountWrap) {
                    ppnOverpaymentAmountWrap.classList.remove('d-none');
                }
                if (autoFillOverpayment === true) {
                    inputOverpaymentUsed.value = maxUsable;
                }
                let enteredUse = Math.max(0, Number(inputOverpaymentUsed.value) || 0);
                if (enteredUse > maxUsable) {
                    enteredUse = maxUsable;
                    inputOverpaymentUsed.value = maxUsable;
                }
                usedOverpayment = enteredUse;
            } else {
                if (ppnOverpaymentAmountWrap) {
                    ppnOverpaymentAmountWrap.classList.add('d-none');
                }
                if (inputOverpaymentUsed) {
                    inputOverpaymentUsed.value = 0;
                }
            }

            const finalCashPay = Math.max(0, rawKurangBayar - usedOverpayment);

            if (finalCashPay > 0) {
                ppnNetCard.classList.add('kurang-bayar');
                ppnNetTitle.textContent = 'PPN Kurang Bayar';
                ppnNetAmount.textContent = formatRupiah(finalCashPay);
                ppnNetSubtitle.textContent = usedOverpayment > 0
                    ? 'Setelah dipotong Saldo 10703 (' + formatRupiah(usedOverpayment) + ')'
                    : 'Wajib disetor ke Negara';
                updateCashRequirement(true);
            } else {
                ppnNetCard.classList.add('lebih-bayar');
                ppnNetTitle.textContent = 'Lunas via Saldo 10703';
                ppnNetAmount.textContent = 'Rp 0';
                ppnNetSubtitle.textContent = 'Dipotong Saldo Lebih Bayar ' + formatRupiah(usedOverpayment) + ' (Kas Rp 0)';
                updateCashRequirement(false);
            }
        } else if (masukan > keluaran) {
            if (ppnOverpaymentBox) {
                ppnOverpaymentBox.classList.add('d-none');
            }
            if (inputUseOverpayment) {
                inputUseOverpayment.checked = false;
            }
            if (inputOverpaymentUsed) {
                inputOverpaymentUsed.value = 0;
            }
            const diff = masukan - keluaran;
            ppnNetCard.classList.add('lebih-bayar');
            ppnNetTitle.textContent = 'PPN Lebih Bayar';
            ppnNetAmount.textContent = formatRupiah(diff);
            ppnNetSubtitle.textContent = 'Masuk ke Saldo 10703 (Kas Rp 0)';
            updateCashRequirement(false);
        } else {
            if (ppnOverpaymentBox) {
                ppnOverpaymentBox.classList.add('d-none');
            }
            if (inputUseOverpayment) {
                inputUseOverpayment.checked = false;
            }
            if (inputOverpaymentUsed) {
                inputOverpaymentUsed.value = 0;
            }
            ppnNetCard.classList.add('nihil');
            ppnNetTitle.textContent = 'PPN Nihil';
            ppnNetAmount.textContent = 'Rp 0';
            ppnNetSubtitle.textContent = 'Tidak ada pengeluaran kas (Rp 0)';
            updateCashRequirement(false);
        }
    }

    function updateCashRequirement(cashRequired) {
        if (sumberDanaHint) {
            sumberDanaHint.classList.toggle('d-none', cashRequired);
        }
        if (ntpnRequiredMark) {
            ntpnRequiredMark.classList.toggle('d-none', !cashRequired);
        }
    }

    async function fetchPeriodSummary() {
        if (!selectJenis || !selectBulan || !selectTahun) return;

        const taxType = selectJenis.value;
        const month = selectBulan.value;
        const year = selectTahun.value;

        const isPpn = taxType === 'PPN';
        panelPpn.classList.toggle('d-none', !isPpn);
        panelPph.classList.toggle('d-none', isPpn);

        if (!isPpn) {
            updateCashRequirement(true);
        }

        if (activeFetchController) {
            activeFetchController.abort();
        }
        activeFetchController = new AbortController();

        if (isPpn && ppnLoadingBadge) {
            ppnLoadingBadge.textContent = 'Mengambil data COA 20301 & 10701...';
        }

        try {
            const url = new URL(routes.periodSummary, window.location.origin);
            url.searchParams.set('tax_type', taxType);
            url.searchParams.set('month', month);
            url.searchParams.set('year', year);

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                signal: activeFetchController.signal,
            });

            const json = await response.json();
            if (!response.ok || !json.success) {
                throw new Error(json.message || 'Gagal mengambil data saldo masa pajak.');
            }

            const data = json.data;
            if (isPpn) {
                currentAvailableOverpayment = Number(data.available_overpayment) || 0;
                ppnPeriodBadge.textContent = data.period_label;
                ppnLoadingBadge.textContent = 'Data diambil dari COA 20301 & 10701';
                inputPpnKeluaran.value = data.ppn_keluaran;
                inputPpnMasukan.value = data.ppn_masukan;
                ppnKeluaranMeta.textContent = 'Pajak dipungut (Kredit) • ' + data.keluaran_count + ' entri jurnal';
                ppnMasukanMeta.textContent = 'Kredit pajak (Debet) • ' + data.masukan_count + ' entri jurnal';
                if (inputUseOverpayment) {
                    inputUseOverpayment.checked = (currentAvailableOverpayment > 0 && Number(data.ppn_keluaran) > Number(data.ppn_masukan));
                }
                updatePpnLiveCard(true);
            } else {
                pphPanelHeading.textContent = data.tax_label;
                pphCoaBadge.textContent = 'COA: ' + data.account_code;
                pphPeriodBadge.textContent = data.period_label;
                pphRecordedBalance.textContent = formatRupiah(data.recorded_balance);
                pphEntryMeta.textContent = data.entry_count + ' transaksi jurnal pada masa ' + data.period_label;
                inputNominalPph.value = data.recorded_balance;
                updateCashRequirement(true);
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            if (isPpn && ppnLoadingBadge) {
                ppnLoadingBadge.textContent = 'Gagal memuat data otomatis';
            }
            showFormError(err.message || 'Gagal mengambil saldo COA masa pajak.');
        }
    }

    if (btnOpenBayar && modalBayarEl) {
        const modalBayar = new bootstrap.Modal(modalBayarEl);
        btnOpenBayar.addEventListener('click', function () {
            clearFormError();
            if (inputNtpn) inputNtpn.value = '';
            if (inputNotes) inputNotes.value = '';
            modalBayar.show();
            fetchPeriodSummary();
        });

        selectJenis.addEventListener('change', function () {
            clearFormError();
            fetchPeriodSummary();
        });
        selectBulan.addEventListener('change', function () {
            clearFormError();
            fetchPeriodSummary();
        });
        selectTahun.addEventListener('change', function () {
            clearFormError();
            fetchPeriodSummary();
        });
        inputPpnKeluaran.addEventListener('input', function () { updatePpnLiveCard(true); });
        inputPpnMasukan.addEventListener('input', function () { updatePpnLiveCard(true); });
        if (inputUseOverpayment) {
            inputUseOverpayment.addEventListener('change', function () { updatePpnLiveCard(true); });
        }
        if (inputOverpaymentUsed) {
            inputOverpaymentUsed.addEventListener('input', function () { updatePpnLiveCard(false); });
        }

        formBayar.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearFormError();

            const payload = {
                tax_type: selectJenis.value,
                tax_period_month: Number(selectBulan.value),
                tax_period_year: Number(selectTahun.value),
                payment_date: inputTanggal.value,
                cast_account_id: selectSumberDana.value ? Number(selectSumberDana.value) : null,
                ntpn: inputNtpn.value.trim(),
                notes: inputNotes.value.trim(),
                ppn_keluaran: Number(inputPpnKeluaran.value) || 0,
                ppn_masukan: Number(inputPpnMasukan.value) || 0,
                use_overpayment: !!(inputUseOverpayment && inputUseOverpayment.checked),
                ppn_overpayment_used: inputOverpaymentUsed ? (Number(inputOverpaymentUsed.value) || 0) : 0,
                nominal_pph: Number(inputNominalPph.value) || 0,
            };

            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Menyimpan...';

            try {
                const response = await fetch(routes.store, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const json = await response.json();
                if (!response.ok || !json.success) {
                    const firstErr = json.errors ? Object.values(json.errors)[0][0] : (json.message || 'Gagal menyimpan penyetoran pajak.');
                    showFormError(firstErr);
                    return;
                }

                modalBayar.hide();
                showToast(json.message || 'Penyetoran pajak berhasil disimpan.', 'success');
                setTimeout(function () {
                    window.location.reload();
                }, 600);
            } catch (err) {
                showFormError('Terjadi kesalahan jaringan saat menyimpan penyetoran pajak.');
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.textContent = 'Proses & Simpan Pembayaran';
            }
        });
    }

    // ==========================
    // DataTable AJAX Server-Side
    // ==========================
    const taxTableEl = document.getElementById('taxPaymentTable');
    const taxCountBadge = document.getElementById('taxCountBadge');

    if (taxTableEl && typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.DataTable !== 'undefined') {
        window.jQuery(taxTableEl).DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            dom: '<"row align-items-center mb-2"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-md-end"f>>rt<"row align-items-center mt-3"<"col-sm-12 col-md-6 d-flex justify-content-md-start"p><"col-sm-12 col-md-6 text-md-end"i>>',
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [[4, 'desc']],
            ajax: {
                url: routes.datatable,
                type: 'GET',
                data: function (d) {
                    d.year = selectedYear;
                },
                dataSrc: function (json) {
                    if (taxCountBadge && typeof json.recordsTotal !== 'undefined') {
                        taxCountBadge.textContent = json.recordsTotal + ' Catatan Setoran';
                    }
                    return json.data || [];
                },
            },
            language: {
                processing: 'Memuat data...',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ catatan',
                infoEmpty: 'Menampilkan 0 sampai 0 dari 0 catatan',
                infoFiltered: '(disaring dari _MAX_ total catatan)',
                zeroRecords: 'Belum ada catatan penyetoran pajak untuk periode yang dipilih.',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya',
                },
            },
            columns: [
                {
                    data: 'period_label',
                    className: 'fw-semibold',
                    render: function (data) { return data; },
                },
                {
                    data: 'tax_label',
                    createdCell: function (td, cellData, rowData) {
                        td.replaceChildren();
                        const badge = document.createElement('span');
                        if (rowData.tax_group === 'expense') {
                            badge.className = 'tax-badge-pph-expense';
                        } else if (rowData.tax_group === 'liability') {
                            badge.className = 'tax-badge-pph-liability';
                        } else {
                            badge.className = 'tax-badge-ppn';
                        }
                        badge.textContent = rowData.tax_label || '-';
                        td.appendChild(badge);

                        if (rowData.tax_type === 'PPN' && rowData.ppn_status === 'LEBIH_BAYAR') {
                            const sub = document.createElement('div');
                            sub.className = 'small text-success mt-1 fw-semibold';
                            sub.textContent = (Number(rowData.ppn_overpayment_added) || 0) > 0
                                ? '+' + rowData.ppn_overpayment_added_formatted + ' ke Saldo 10703'
                                : 'Kompensasi Lebih Bayar';
                            td.appendChild(sub);
                        } else if (rowData.tax_type === 'PPN' && (Number(rowData.ppn_overpayment_used) || 0) > 0) {
                            const sub = document.createElement('div');
                            sub.className = 'small text-primary mt-1 fw-semibold';
                            sub.textContent = 'Dipotong Saldo 10703: ' + rowData.ppn_overpayment_used_formatted;
                            td.appendChild(sub);
                        } else if (rowData.tax_type === 'PPN' && rowData.ppn_status === 'NIHIL') {
                            const sub = document.createElement('div');
                            sub.className = 'small text-muted mt-1';
                            sub.textContent = 'Nihil';
                            td.appendChild(sub);
                        }
                    },
                },
                {
                    data: 'nominal_paid_formatted',
                    className: 'fw-bold',
                },
                {
                    data: 'ntpn',
                    createdCell: function (td, cellData, rowData) {
                        td.replaceChildren();
                        const ntpnDiv = document.createElement('div');
                        ntpnDiv.className = 'fw-semibold text-dark small';
                        ntpnDiv.textContent = rowData.ntpn || '-';
                        td.appendChild(ntpnDiv);

                        const bankDiv = document.createElement('div');
                        bankDiv.className = 'text-muted small';
                        bankDiv.textContent = rowData.bank_display || '-';
                        td.appendChild(bankDiv);
                    },
                },
                {
                    data: 'payment_date_formatted',
                    className: 'text-muted',
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-end text-nowrap',
                    createdCell: function (td, cellData, rowData) {
                        td.replaceChildren();

                        const detailBtn = document.createElement('button');
                        detailBtn.type = 'button';
                        detailBtn.className = 'btn btn-sm btn-outline-primary btn-detail-jurnal me-1';
                        detailBtn.setAttribute('data-id', rowData.id);
                        detailBtn.style.borderRadius = '8px';

                        const detailIcon = document.createElement('i');
                        detailIcon.className = 'la la-file-alt me-1';
                        detailBtn.appendChild(detailIcon);
                        detailBtn.appendChild(document.createTextNode('Detail Jurnal'));
                        td.appendChild(detailBtn);

                        if (rowData.can_delete) {
                            const delBtn = document.createElement('button');
                            delBtn.type = 'button';
                            delBtn.className = 'btn btn-sm btn-outline-danger btn-delete-tax';
                            delBtn.setAttribute('data-id', rowData.id);
                            delBtn.setAttribute('data-label', (rowData.tax_label || '') + ' - ' + (rowData.period_label || ''));
                            delBtn.setAttribute('title', 'Hapus & Batalkan Jurnal');
                            delBtn.style.borderRadius = '8px';

                            const delIcon = document.createElement('i');
                            delIcon.className = 'la la-trash';
                            delBtn.appendChild(delIcon);
                            td.appendChild(delBtn);
                        }
                    },
                },
            ],
        });
    }

    // ==========================
    // Modal: Detail Jurnal (Delegated)
    // ==========================
    const modalDetailEl = document.getElementById('modalDetailJurnal');
    if (modalDetailEl) {
        const modalDetail = new bootstrap.Modal(modalDetailEl);
        const djStatusBadge = document.getElementById('djStatusBadge');
        const djPeriod = document.getElementById('djPeriod');
        const djTaxLabel = document.getElementById('djTaxLabel');
        const djNtpn = document.getElementById('djNtpn');
        const djDate = document.getElementById('djDate');
        const djTableBody = document.getElementById('djTableBody');
        const djTotalDebit = document.getElementById('djTotalDebit');
        const djTotalCredit = document.getElementById('djTotalCredit');
        const djMechanismNote = document.getElementById('djMechanismNote');

        document.addEventListener('click', async function (e) {
            const btn = e.target.closest('.btn-detail-jurnal');
            if (!btn) return;
            const id = btn.getAttribute('data-id');
            if (!id) return;

            djTableBody.replaceChildren();
            const loadingRow = document.createElement('tr');
            const loadingCell = document.createElement('td');
            loadingCell.colSpan = 4;
            loadingCell.className = 'text-center py-4 text-muted';
            loadingCell.textContent = 'Memuat rincian jurnal...';
            loadingRow.appendChild(loadingCell);
            djTableBody.appendChild(loadingRow);

            modalDetail.show();

            try {
                const response = await fetch(routes.detailBase + '/' + encodeURIComponent(id) + '/detail-journal', {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                });
                const json = await response.json();
                if (!response.ok || !json.success) {
                    throw new Error(json.message || 'Gagal memuat detail jurnal.');
                }

                const d = json.data;
                djStatusBadge.textContent = d.status || 'POSTED';
                djPeriod.textContent = d.period_label || '-';
                djTaxLabel.textContent = d.tax_label || '-';
                djNtpn.textContent = d.ntpn || '-';
                djDate.textContent = d.payment_date || '-';
                djTotalDebit.textContent = formatRupiah(d.total_debit);
                djTotalCredit.textContent = formatRupiah(d.total_credit);
                djMechanismNote.textContent = d.mechanism_note || '';

                djTableBody.replaceChildren();
                if (!d.entries || d.entries.length === 0) {
                    const emptyRow = document.createElement('tr');
                    const emptyCell = document.createElement('td');
                    emptyCell.colSpan = 4;
                    emptyCell.className = 'text-center py-3 text-muted';
                    emptyCell.textContent = 'Tidak ada entri jurnal ditemukan.';
                    emptyRow.appendChild(emptyCell);
                    djTableBody.appendChild(emptyRow);
                } else {
                    d.entries.forEach(function (entry) {
                        const tr = document.createElement('tr');

                        const tdCode = document.createElement('td');
                        tdCode.className = 'px-3 py-2 fw-semibold';
                        tdCode.textContent = entry.code;
                        tr.appendChild(tdCode);

                        const tdName = document.createElement('td');
                        tdName.className = 'px-3 py-2';
                        const nameDiv = document.createElement('div');
                        nameDiv.className = 'fw-semibold text-dark';
                        nameDiv.textContent = entry.name;
                        tdName.appendChild(nameDiv);
                        if (entry.description) {
                            const descDiv = document.createElement('div');
                            descDiv.className = 'small text-muted';
                            descDiv.textContent = entry.description;
                            tdName.appendChild(descDiv);
                        }
                        tr.appendChild(tdName);

                        const tdDebit = document.createElement('td');
                        tdDebit.className = 'px-3 py-2 text-end fw-semibold';
                        tdDebit.textContent = entry.debit > 0 ? formatRupiah(entry.debit) : '-';
                        tr.appendChild(tdDebit);

                        const tdCredit = document.createElement('td');
                        tdCredit.className = 'px-3 py-2 text-end fw-semibold';
                        tdCredit.textContent = entry.credit > 0 ? formatRupiah(entry.credit) : '-';
                        tr.appendChild(tdCredit);

                        djTableBody.appendChild(tr);
                    });
                }
            } catch (err) {
                djTableBody.replaceChildren();
                const errRow = document.createElement('tr');
                const errCell = document.createElement('td');
                errCell.colSpan = 4;
                errCell.className = 'text-center py-3 text-danger';
                errCell.textContent = err.message || 'Gagal memuat detail jurnal.';
                errRow.appendChild(errCell);
                djTableBody.appendChild(errRow);
            }
        });
    }

    // ==========================
    // Modal: Hapus Penyetoran Pajak (Delegated)
    // ==========================
    const modalDeleteEl = document.getElementById('modalDeleteTaxPayment');
    if (modalDeleteEl) {
        const modalDelete = new bootstrap.Modal(modalDeleteEl);
        const deleteTaxLabel = document.getElementById('deleteTaxLabel');
        const btnConfirmDelete = document.getElementById('btnConfirmDeleteTax');
        let deleteTargetId = null;

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-delete-tax');
            if (!btn) return;
            deleteTargetId = btn.getAttribute('data-id');
            deleteTaxLabel.textContent = btn.getAttribute('data-label') || '-';
            modalDelete.show();
        });

        btnConfirmDelete.addEventListener('click', async function () {
            if (!deleteTargetId) return;
            btnConfirmDelete.disabled = true;
            btnConfirmDelete.textContent = 'Menghapus...';

            try {
                const response = await fetch(routes.detailBase + '/' + encodeURIComponent(deleteTargetId), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const json = await response.json();
                if (!response.ok || !json.success) {
                    showToast(json.message || 'Gagal menghapus data penyetoran pajak.', 'error');
                    return;
                }

                modalDelete.hide();
                showToast(json.message || 'Data penyetoran pajak berhasil dihapus.', 'success');
                setTimeout(function () {
                    window.location.reload();
                }, 500);
            } catch (err) {
                showToast('Terjadi kesalahan jaringan saat menghapus data.', 'error');
            } finally {
                btnConfirmDelete.disabled = false;
                btnConfirmDelete.textContent = 'Ya, Hapus';
            }
        });
    }
})();
</script>
@endpush
