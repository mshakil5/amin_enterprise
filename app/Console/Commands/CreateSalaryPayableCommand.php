<?php

namespace App\Console\Commands;

use App\Models\ChartOfAccount;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateSalaryPayableCommand extends Command
{
    /**
     * Command name & options.
     *
     * Run manually:  php artisan salary:payable
     * Specific month: php artisan salary:payable --month=2026-01
     * Preview only:  php artisan salary:payable --dry-run
     */
    protected $signature = 'salary:payable
                            {--month= : Month to book in Y-m format (default: previous month)}
                            {--dry-run : Preview what will be created, without saving}';

    protected $description = 'Auto-create month-end Salary Payable (Due) transactions for active employees, with loan deduction (Due Adjust).';

    /**
     * Chart of Account used for salary booking.
     * Confirmed by user: id 27 = "SALARY EXPENSE".
     */
    const SALARY_ACCOUNT_ID = 27;
    /**
     * Loan deduction (Due Adjust) toggle.
     * true  = create loan deduction transactions
     * false = salary payable only, no loan deduction
     */
    const LOAN_DEDUCTION = false;

    public function handle(): int
    {
        // ----------------------------------------------------
        // 1. Resolve the month (default: previous month)
        // ----------------------------------------------------
        try {
            $month = $this->option('month')
                ? Carbon::parse($this->option('month') . '-01')->startOfMonth()
                : now()->subMonth()->startOfMonth();
        } catch (\Exception $e) {
            $this->error('Invalid --month. Use Y-m format, example: --month=2026-01');
            return self::FAILURE;
        }

        if ($month->format('Ym') > now()->format('Ym')) {
            $this->error('Cannot book a future month.');
            return self::FAILURE;
        }

        $monthStart = $month->copy()->startOfMonth()->toDateString();
        $monthEnd   = $month->copy()->endOfMonth()->toDateString(); // accounting date: last day of month
        $monthLabel = $month->copy()->endOfMonth()->format('F Y');

        $dryRun = (bool) $this->option('dry-run');

        $this->info('=====================================================');
        $this->info(" Salary Payable run for : {$monthLabel}");
        $this->info(" Transaction date       : {$monthEnd}");
        $this->info($dryRun ? ' Mode                  : DRY RUN (nothing saved)' : ' Mode                  : LIVE');
        $this->info('=====================================================');

        // ----------------------------------------------------
        // 2. Resolve the Salary chart of account
        //    (pinned to id 27 = "SALARY EXPENSE"; if it is ever
        //    deleted, fall back to auto-detect by name)
        // ----------------------------------------------------
        $account = ChartOfAccount::find(self::SALARY_ACCOUNT_ID);

        if (!$account) {
            $account = ChartOfAccount::where('account_head', 'Expenses')
                ->where('account_name', 'like', '%salary%')
                ->orderBy('id')
                ->first();
        }

        if (!$account) {
            $this->error('Salary account not found (id ' . self::SALARY_ACCOUNT_ID . ' and no account named "*salary*" under Expenses).');
            return self::FAILURE;
        }

        $this->info(" Salary account          : [{$account->id}] {$account->account_name}");

        // ----------------------------------------------------
        // 3. Get active employees with salary > 0
        // ----------------------------------------------------
        $employees = User::where('is_employee', 1)
            ->where('status', 1)
            ->where('salary', '>', 0)
            ->orderBy('name')
            ->get();

        if ($employees->isEmpty()) {
            $this->warn('No active employee (is_employee=1, status=1, salary>0) found.');
            return self::SUCCESS;
        }

        $rows   = [];
        $created = 0;
        $skipped = 0;
        $failed  = 0;

        foreach ($employees as $employee) {

            $salary     = (float) $employee->salary;
            $loanCut    = (float) ($employee->loan ?? 0);      // monthly loan installment
            $loanCut    = min($loanCut, $salary);              // can never deduct more than salary
            $netPayable = $salary - $loanCut;

            // salary account is already resolved above (SALARY EXPENSE, id 27)

            // --- duplicate protection (same employee + same account + same month) ---
            $alreadyBooked = Transaction::withTrashed()
                ->where('employee_id', $employee->id)
                ->where('chart_of_account_id', $account->id)
                ->where('table_type', 'Expenses')
                ->where('tran_type', 'Due')
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->exists();

            if ($alreadyBooked) {
                $skipped++;
                $rows[] = [$employee->name, $account->account_name, number_format($salary, 2), number_format($loanCut, 2), 'SKIPPED: already booked'];
                continue;
            }

            if ($dryRun) {

                $loanNote = !self::LOAN_DEDUCTION ? 'no loan' : ($loanCut > 0 ? 'Due Adjust' : 'no loan');
                $rows[] = [$employee->name, $account->account_name, number_format($salary, 2), number_format($loanCut, 2), 'WOULD CREATE (Due + ' . $loanNote . ')'];

                continue;
            }

            // ----------------------------------------------------
            // 4. Create transactions (atomic per employee)
            // ----------------------------------------------------
            try {
                DB::transaction(function () use ($employee, $account, $salary, $loanCut, $netPayable, $monthEnd, $monthLabel) {

                    // ---- TXN 1: Salary Payable (Due) - full gross salary ----
                    $txn = new Transaction();
                    $txn->date               = $monthEnd;                 // last day of month (accounting rule)
                    $txn->table_type         = 'Expenses';
                    $txn->tran_type          = 'Due';
                    $txn->payment_type       = 'Account Payable';
                    $txn->chart_of_account_id = $account->id;              // Salary / Staff Salary account
                    $txn->expense_id         = $account->id;
                    $txn->liability_id       = $account->id;               // payable holder = same salary account
                    $txn->employee_id        = $employee->id;
                    $txn->amount             = $salary;
                    $txn->at_amount          = $salary;                    // no vat/tax on salary
                    $txn->ref                = 'SAL-' . date('ym', strtotime($monthEnd));
                    $txn->description        = "{$monthLabel} salary payable - {$employee->name}"
                        . (self::LOAN_DEDUCTION && $loanCut > 0 ? " (loan deduction " . number_format($loanCut, 2) . ", net payable " . number_format($netPayable, 2) . ")" : '');
                    $txn->status             = 1;
                    $txn->save();

                    // tran_id in existing system format: EX + ymd + 4-digit id
                    $txn->tran_id = 'EX' . date('ymd', strtotime($monthEnd)) . str_pad($txn->id, 4, '0', STR_PAD_LEFT);
                    $txn->save();

                    // ---- TXN 2: Loan deduction (Due Adjust) - reduces net payable ----
                    if (self::LOAN_DEDUCTION && $loanCut > 0) {

                        $alreadyAdjusted = Transaction::withTrashed()
                            ->where('employee_id', $employee->id)
                            ->where('chart_of_account_id', $account->id)
                            ->where('table_type', 'Expenses')
                            ->where('tran_type', 'Due Adjust')
                            ->whereBetween('date', [$monthEnd, $monthEnd])
                            ->exists();

                        if (!$alreadyAdjusted) {
                            $adj = new Transaction();
                            $adj->date                = $monthEnd;
                            $adj->table_type          = 'Expenses';
                            $adj->tran_type           = 'Due Adjust';
                            $adj->payment_type        = 'Account Payable';
                            $adj->chart_of_account_id = $account->id;
                            $adj->expense_id          = $account->id;
                            $adj->liability_id        = $account->id;
                            $adj->employee_id         = $employee->id;
                            $adj->amount              = $loanCut;
                            $adj->at_amount           = $loanCut;
                            $adj->ref                 = $txn->tran_id;     // link to the salary Due txn
                            $adj->description         = "Loan deduction from {$monthLabel} salary - {$employee->name}";
                            $adj->status              = 1;
                            $adj->save();

                            $adj->tran_id = 'EX' . date('ymd', strtotime($monthEnd)) . str_pad($adj->id, 4, '0', STR_PAD_LEFT);
                            $adj->save();
                        }
                    }
                });

                $created++;
                $loanNote2 = self::LOAN_DEDUCTION && $loanCut > 0 ? 'CREATED (Due + Due Adjust)' : 'CREATED (Due)';
                $rows[] = [$employee->name, $account->account_name, number_format($salary, 2), number_format($loanCut, 2), $loanNote2];
            } catch (\Exception $e) {
                $failed++;
                $rows[] = [$employee->name, $account->account_name, number_format($salary, 2), number_format($loanCut, 2), 'FAILED: ' . $e->getMessage()];

                Log::error('GenerateSalaryPayable failed for employee', [
                    'employee_id' => $employee->id,
                    'month'       => $monthLabel,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        // ----------------------------------------------------
        // 5. Report
        // ----------------------------------------------------
        $this->table(['Employee', 'Account', 'Salary', 'Loan Cut', 'Result'], $rows);
        $this->info("Done. Created: {$created}, Skipped: {$skipped}, Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
