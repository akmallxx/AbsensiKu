<?php

namespace Modules\Finance\Services;

use App\Core\CodeGeneratorService;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

/**
 * Enforces double-entry bookkeeping (SUM(debit) == SUM(credit)) before posting any journal.
 */
class JournalService
{
    /**
     * @param list<array{account_id:int, debit:float, credit:float, memo?:string}> $lines
     */
    public static function post(
        string $date,
        string $description,
        string $refType = 'manual',
        ?int $refId = null,
        array $lines = [],
        ?BaseConnection $db = null
    ): int {
        $db ??= \Config\Database::connect();

        if (count($lines) < 2) {
            throw new InvalidArgumentException('Jurnal harus memiliki minimal 2 baris (debit dan kredit).');
        }

        $totalDebit  = 0.0;
        $totalCredit = 0.0;
        foreach ($lines as $line) {
            $d = round((float) ($line['debit'] ?? 0), 2);
            $c = round((float) ($line['credit'] ?? 0), 2);
            if ($d < 0 || $c < 0 || ($d > 0 && $c > 0) || ($d == 0.0 && $c == 0.0)) {
                throw new InvalidArgumentException('Setiap baris jurnal harus bernilai positif pada debit ATAU kredit.');
            }
            $totalDebit  += $d;
            $totalCredit += $c;
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new InvalidArgumentException(sprintf('Jurnal tidak seimbang: Debit %.2f vs Kredit %.2f.', $totalDebit, $totalCredit));
        }

        $journalNo = CodeGeneratorService::nextCode('fin_journals', 'journal_no', 'JRN/' . date('Ym', strtotime($date)) . '/', 4, $db);

        $db->transStart();
        $db->table('fin_journals')->insert([
            'journal_no'     => $journalNo,
            'journal_date'   => $date,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'description'    => $description,
            'total_debit'    => $totalDebit,
            'total_credit'   => $totalCredit,
            'status'         => 'posted',
            'created_by'     => session()->get('user_id') ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $journalId = (int) $db->insertID();

        foreach ($lines as $line) {
            $db->table('fin_journal_lines')->insert([
                'journal_id' => $journalId,
                'account_id' => (int) $line['account_id'],
                'debit'      => round((float) ($line['debit'] ?? 0), 2),
                'credit'     => round((float) ($line['credit'] ?? 0), 2),
                'memo'       => (string) ($line['memo'] ?? ''),
            ]);
        }
        $db->transComplete();

        return $journalId;
    }
}
