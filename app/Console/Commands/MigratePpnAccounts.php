<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\InvoiceClient;
use App\Models\JournalEntry;
use App\Models\TaxPayment;
use App\Models\Voucher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigratePpnAccounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:ppn-accounts
                            {--dry-run : Simulasi tanpa menyimpan perubahan ke database}
                            {--key= : Batch key khusus untuk logging di action_logs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memindahkan histori jurnal PPN dari 50303 ke 20301 (Invoice/PPN Keluaran) & 10701 (Voucher/PPN Masukan), serta menormalkan entri lama InvoiceClient di 20301 ke posisi Kredit.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $batchKey = $this->option('key') ?: uniqid('migrate-ppn-');

        $this->info('=== Migrasi Akun Jurnal PPN (50303 -> 20301 & 10701) ===');
        if ($dryRun) {
            $this->warn('[DRY-RUN MODE] Tidak ada perubahan yang akan disimpan ke database.');
        } else {
            $this->warn("Batch Key: {$batchKey}");
            TaxPayment::ensureTaxAccountsExist();
        }

        $acct50303 = Account::where('code', '50303')->first();
        $acct20301 = Account::where('code', TaxPayment::PPN_KELUARAN_CODE)->first();
        $acct10701 = Account::where('code', TaxPayment::PPN_MASUKAN_CODE)->first();

        if (!$acct20301 || !$acct10701) {
            $this->error('Akun target 20301 (PPN Keluaran) atau 10701 (PPN Masukan) belum ditemukan di tabel accounts.');
            return self::FAILURE;
        }

        // 1. 50303 -> 20301 (InvoiceClient, Kredit)
        $invoiceFrom50303 = $acct50303
            ? JournalEntry::where('account_id', $acct50303->id)
                ->where('reference_type', InvoiceClient::class)
                ->get()
            : collect();

        // 2. 50303 -> 10701 (Voucher, Debet)
        $voucherFrom50303 = $acct50303
            ? JournalEntry::where('account_id', $acct50303->id)
                ->where('reference_type', Voucher::class)
                ->get()
            : collect();

        // 3. Normalisasi entri lama InvoiceClient di 20301 yang masih di Debet -> Kredit
        $legacyInvoiceIn20301 = JournalEntry::where('account_id', $acct20301->id)
            ->where('reference_type', InvoiceClient::class)
            ->where('debit', '>', 0)
            ->where('credit', '=', 0)
            ->get();

        // 4. Entri lain di 50303 (selain InvoiceClient & Voucher) untuk laporan saja
        $otherIn50303 = $acct50303
            ? JournalEntry::where('account_id', $acct50303->id)
                ->where(function ($q) {
                    $q->whereNull('reference_type')
                        ->orWhereNotIn('reference_type', [InvoiceClient::class, Voucher::class]);
                })
                ->get()
            : collect();

        $sumInv50303 = $invoiceFrom50303->sum(fn ($j) => (float) ($j->credit > 0 ? $j->credit : $j->debit));
        $sumVch50303 = $voucherFrom50303->sum(fn ($j) => (float) ($j->debit > 0 ? $j->debit : $j->credit));
        $sumLegacy20301 = $legacyInvoiceIn20301->sum(fn ($j) => (float) $j->debit);

        $this->table(
            ['Kategori Migrasi', 'Jumlah Baris', 'Total Nominal'],
            [
                ['50303 (InvoiceClient) -> 20301 PPN Keluaran [Kredit]', $invoiceFrom50303->count(), 'Rp ' . number_format($sumInv50303, 2, ',', '.')],
                ['50303 (Voucher) -> 10701 PPN Masukan [Debet]', $voucherFrom50303->count(), 'Rp ' . number_format($sumVch50303, 2, ',', '.')],
                ['20301 (InvoiceClient lama Debet -> Kredit)', $legacyInvoiceIn20301->count(), 'Rp ' . number_format($sumLegacy20301, 2, ',', '.')],
                ['50303 (Lainnya / dilewati)', $otherIn50303->count(), '-'],
            ]
        );

        if ($otherIn50303->isNotEmpty()) {
            $this->warn("Terdapat {$otherIn50303->count()} entri non-Invoice/Voucher di 50303 yang tidak dipindahkan otomatis:");
            foreach ($otherIn50303 as $other) {
                $this->line("  - ID #{$other->id} | {$other->date} | ref: {$other->reference_type}#{$other->reference_id} | D: {$other->debit} | K: {$other->credit} | {$other->description}");
            }
        }

        $totalToProcess = $invoiceFrom50303->count() + $voucherFrom50303->count() + $legacyInvoiceIn20301->count();
        if ($totalToProcess === 0) {
            $this->info('Tidak ada data jurnal PPN yang perlu dimigrasi.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Dry-run selesai. Total {$totalToProcess} baris siap dimigrasi. Jalankan tanpa --dry-run untuk eksekusi.");
            return self::SUCCESS;
        }

        $hasActionLogs = Schema::hasTable('action_logs');

        DB::beginTransaction();
        try {
            $logAction = function (JournalEntry $journal) use ($hasActionLogs, $batchKey) {
                if (!$hasActionLogs) {
                    return;
                }
                DB::table('action_logs')->insert([
                    'batch_key' => $batchKey,
                    'loggable_type' => JournalEntry::class,
                    'loggable_id' => $journal->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            };

            // 1. Pindah 50303 (InvoiceClient) -> 20301 (Kredit)
            foreach ($invoiceFrom50303 as $journal) {
                $logAction($journal);
                $journal->account_id = $acct20301->id;
                if ((float) $journal->credit == 0.0 && (float) $journal->debit > 0.0) {
                    $journal->credit = $journal->debit;
                    $journal->debit = 0;
                }
                $journal->save();
            }

            // 2. Pindah 50303 (Voucher) -> 10701 (Debet)
            foreach ($voucherFrom50303 as $journal) {
                $logAction($journal);
                $journal->account_id = $acct10701->id;
                if ((float) $journal->debit == 0.0 && (float) $journal->credit > 0.0) {
                    $journal->debit = $journal->credit;
                    $journal->credit = 0;
                }
                $journal->save();
            }

            // 3. Normalisasi 20301 (InvoiceClient lama Debet -> Kredit)
            foreach ($legacyInvoiceIn20301 as $journal) {
                $logAction($journal);
                $journal->credit = $journal->debit;
                $journal->debit = 0;
                $journal->save();
            }

            DB::commit();
            $this->info("Migrasi selesai! Total {$totalToProcess} baris berhasil diperbarui. Batch Key: [{$batchKey}]");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Gagal melakukan migrasi: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
