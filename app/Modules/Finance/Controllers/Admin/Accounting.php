<?php

namespace Modules\Finance\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Finance\Services\JournalService;

class Accounting extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $accounts = $db->table('fin_accounts')->orderBy('code', 'ASC')->get()->getResultArray();
        $journals = $db->table('fin_journals')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();

        // Trial Balance / Laba-Rugi aggregate in 1 query
        $tbRows = $db->table('fin_accounts a')
            ->select('a.id, a.code, a.name, a.type, a.normal_balance, COALESCE(SUM(l.debit), 0) as sum_debit, COALESCE(SUM(l.credit), 0) as sum_credit')
            ->join('fin_journal_lines l', 'l.account_id = a.id', 'left')
            ->groupBy('a.id, a.code, a.name, a.type, a.normal_balance')
            ->orderBy('a.code', 'ASC')
            ->get()
            ->getResultArray();

        $totalRevenue = 0.0;
        $totalExpense = 0.0;
        foreach ($tbRows as &$row) {
            $d = (float) $row['sum_debit'];
            $c = (float) $row['sum_credit'];
            $balance = $row['normal_balance'] === 'debit' ? ($d - $c) : ($c - $d);
            $row['balance'] = $balance;
            if ($row['type'] === 'revenue') {
                $totalRevenue += $balance;
            } elseif ($row['type'] === 'expense') {
                $totalExpense += $balance;
            }
        }
        unset($row);

        return view('Modules\Finance\Views\accounting', [
            'title'        => 'Akuntansi & Jurnal Umum',
            'subtitle'     => 'Chart of Accounts, pencatatan jurnal berpasangan, dan ringkasan Laba/Rugi.',
            'accounts'     => $accounts,
            'journals'     => $journals,
            'trialBalance' => $tbRows,
            'totalRevenue' => $totalRevenue,
            'totalExpense' => $totalExpense,
            'netIncome'    => $totalRevenue - $totalExpense,
        ]);
    }

    public function storeAccount()
    {
        $db   = \Config\Database::connect();
        $type = (string) $this->request->getPost('type');
        $norm = in_array($type, ['asset', 'expense'], true) ? 'debit' : 'credit';

        $db->table('fin_accounts')->insert([
            'code'           => trim((string) $this->request->getPost('code')),
            'name'           => trim((string) $this->request->getPost('name')),
            'type'           => $type,
            'normal_balance' => $norm,
            'is_active'      => 1,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'fin_accounts', $db->insertID(), 'Tambah akun COA ' . $this->request->getPost('code'));

        return redirect()->to(base_url('admin/finance/journals'))->with('success', 'Akun COA berhasil ditambahkan.');
    }

    public function storeJournal()
    {
        $date       = $this->request->getPost('journal_date') ?: date('Y-m-d');
        $desc       = trim((string) $this->request->getPost('description'));
        $debitAcc   = (int) $this->request->getPost('debit_account_id');
        $creditAcc  = (int) $this->request->getPost('credit_account_id');
        $amount     = (float) $this->request->getPost('amount');

        if ($debitAcc === $creditAcc) {
            return redirect()->back()->with('error', 'Akun Debit dan Kredit tidak boleh sama.');
        }

        try {
            $id = JournalService::post($date, $desc, 'manual', null, [
                ['account_id' => $debitAcc, 'debit' => $amount, 'credit' => 0, 'memo' => $desc],
                ['account_id' => $creditAcc, 'debit' => 0, 'credit' => $amount, 'memo' => $desc],
            ]);
            AuditService::log('create', 'fin_journals', $id, 'Posting jurnal: ' . $desc);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('admin/finance/journals'))->with('success', 'Jurnal umum berhasil diposting.');
    }
}
