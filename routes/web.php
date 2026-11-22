<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImportAccountController;
use GuzzleHttp\Psr7\Response;

Route::get('/', function () {
    return redirect('/admin/login');
});

Route::get('/simulasi-loan', function () {
    $kode = request()->get('kode', 'LOAN-F6CTJMCS');
    
    $flag = \App\Models\LoanTransactionFlag::where('kode', $kode)->first();
    if (!$flag) {
        return "Data LoanTransactionFlag dengan kode {$kode} tidak ditemukan di database.";
    }

    // Ambil data persis seperti kueri showTransaction
    $transactions = \App\Models\AccountTransaction::select([
            'account_transactions.id',
            'account_transactions.cast_account_id',
            'account_transactions.cast_account_destination_id',
            'loan_transaction_flags.id as flag_id',
            'loan_transaction_flags.kode as kode',
            'loan_transaction_flags.total_price as flag_total_price',
            'account_transactions.date_transaction',
            'account_transactions.total_saldo_after as loan_remaining',
            'account_transactions.nominal_transaction as nominal',
            'account_transactions.description',
            'account_transactions.status',
        ])
        ->join("loan_transaction_flags", function ($join) {
            $join->on('loan_transaction_flags.id', '=', 'account_transactions.reference_id')
                ->where('account_transactions.reference_type', \App\Models\LoanTransactionFlag::class);
        })
        ->where('account_transactions.cast_account_id', 62)
        ->where('loan_transaction_flags.id', $flag->id)
        ->orderByDesc('account_transactions.reference_id')
        ->orderBy('account_transactions.id')
        ->get();

    $html = "<h2>Simulasi Kueri showTransaction(): {$kode}</h2>";
    $html .= "<p><strong>ID Flag:</strong> {$flag->id} | <strong>Total Pinjaman Awal (Flag):</strong> Rp " . number_format($flag->total_price, 0, ',', '.') . "</p>";
    
    $html .= "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse; width:100%;'>";
    $html .= "<tr style='background:#f2f2f2;'>
                <th>ID Transaksi</th>
                <th>Tipe Row</th>
                <th>Tanggal</th>
                <th>Sisa Pinjaman (loan_str)</th>
                <th>Nominal (nominal_str)</th>
                <th>Keterangan</th>
                <th>Status</th>
              </tr>";

    // Simulasi penentuan Header vs Child persis seperti showTransaction
    $current_kode = null;
    $running_balance = $flag->total_price;

    foreach ($transactions as $index => $t) {
        $is_header = ($current_kode !== $t->kode);
        if ($is_header) {
            $current_kode = $t->kode;
            $nominal_str = "-";
            $loan_str = "Rp " . number_format($flag->total_price, 0, ',', '.');
        } else {
            $nominal_val = $t->nominal ?? $t->nominal_transaction ?? 0;
            $nominal_str = "Rp " . number_format($nominal_val, 0, ',', '.');
            $running_balance -= $nominal_val;
            $loan_str = "Rp " . number_format(max(0, $running_balance), 0, ',', '.');
        }

        $tipe_str = $is_header ? 'Header (Group Baris 1)' : 'Child (Angsuran ' . $index . ')';

        $html .= "<tr>
                    <td style='text-align:center; font-weight:bold; color:#0066cc;'>#{$t->id}</td>
                    <td><strong>{$tipe_str}</strong></td>
                    <td>{$t->date_transaction}</td>
                    <td style='font-weight:bold; color:#28a745; font-size:1.1em;'>{$loan_str}</td>
                    <td>{$nominal_str}</td>
                    <td>{$t->description}</td>
                    <td>{$t->status}</td>
                  </tr>";
    }
    $html .= "</table>";

    return $html;
});
