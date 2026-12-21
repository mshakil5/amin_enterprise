<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\JournalVoucher;
use App\Models\PetrolPump;
use App\Models\Vendor;
use App\Models\VendorSequenceNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class JournalVoucherController extends Controller
{
    /**
     * Index page + DataTables ajax endpoint (same pattern as EquityController)
     */
    public function index(Request $request)
    {
        // NOTE: replace '24' with your actual permission id for journal vouchers
        if (!(in_array('24', json_decode(auth()->user()->role->permission)))) {
            return redirect()->back()->with('error', 'Sorry, You do not have permission to access that page.');
        }

        if ($request->ajax()) {
            // One row per voucher: the DEBIT leg is the base row,
            // the credit leg is loaded through the creditEntry relation
             $vouchers = JournalVoucher::with([
                    'chartOfAccount', 'client', 'vendor', 'petrolPump', 'account',
                    'creditEntry.chartOfAccount', 'creditEntry.client',
                    'creditEntry.vendor', 'creditEntry.petrolPump',
                ])
                ->where('dc', 'D');

            if ($request->filled('start_date')) {
                $endDate = $request->filled('end_date') ? $request->input('end_date') : now()->endOfDay();
                $vouchers->whereBetween('date', [$request->input('start_date'), $endDate]);
            }

            if ($request->filled('voucher_no')) {
                $vouchers->where('voucher_no', 'like', '%' . $request->input('voucher_no') . '%');
            }

            if ($request->filled('journal_type') && $request->journal_type != 'all') {
                $vouchers->where('journal_type', $request->input('journal_type'));
            }

            if ($request->filled('status') && $request->status != 'all') {
                $vouchers->where('status', $request->input('status'));
            }

            // Filter by debit / credit chart of account
            if ($request->filled('debit_account_id')) {
                $vouchers->where('chart_of_account_id', $request->input('debit_account_id'));
            }
            if ($request->filled('credit_account_id')) {
                $vouchers->whereHas('creditEntry', function ($query) use ($request) {
                    $query->where('chart_of_account_id', $request->input('credit_account_id'));
                });
            }

            if ($request->filled('debit_party')) {
                [$type, $pid] = explode(':', $request->input('debit_party'));
                $vouchers->where('party_type', $type)->where($type . '_id', $pid);
            }
            if ($request->filled('credit_party')) {
                [$type, $pid] = explode(':', $request->input('credit_party'));
                $vouchers->whereHas('creditEntry', function ($q) use ($type, $pid) {
                    $q->where('party_type', $type)->where($type . '_id', $pid);
                });
            }

            $vouchers = $vouchers->latest();

            return DataTables::of($vouchers)
                ->addIndexColumn()
                ->addColumn('debit_account', function ($row) {
                    return $row->party_name ?? '<span class="text-muted">N/A</span>';
                })
                ->addColumn('credit_account', function ($row) {
                    return $row->creditEntry?->party_name ?? '<span class="text-muted">N/A</span>';
                })
                ->addColumn('accountname', function ($row) {
                    return $row->account
                        ? '<span class="badge badge-light">' . $row->account->type . '</span>'
                        : '<span class="text-muted">-</span>';
                })
                ->addColumn('amount_formatted', function ($row) {
                    return '<span class="font-weight-bold text-info">' . number_format(abs($row->amount), 2) . '</span>';
                })
                ->addColumn('status_badge', function ($row) {
                    $configs = [
                        0 => ['badge-danger',  'fa-times-circle',   'Cancelled'],
                        1 => ['badge-warning', 'fa-spinner',        'Processing'],
                        2 => ['badge-secondary','fa-pause-circle',  'Hold'],
                        3 => ['badge-success', 'fa-check-circle',   'Completed'],
                    ];
                    $c = $configs[$row->status] ?? ['badge-secondary', 'fa-question', 'Unknown'];
                    return '<span class="badge ' . $c[0] . '"><i class="fas ' . $c[1] . ' mr-1"></i>' . $c[2] . '</span>';
                })
                ->addColumn('payment_badge', function ($row) {
                    if (!$row->payment_type) return '<span class="text-muted">-</span>';
                    $configs = [
                        'Cash' => ['badge-info',    'fa-money-bill'],
                        'Bank' => ['badge-primary', 'fa-university'],
                    ];
                    $c = $configs[$row->payment_type] ?? ['badge-secondary', 'fa-question'];
                    return '<span class="badge ' . $c[0] . '"><i class="fas ' . $c[1] . ' mr-1"></i>' . $row->payment_type . '</span>';
                })
                ->addColumn('action', function ($row) {
                    return '<button type="button" class="btn btn-warning btn-action edit-btn" data-id="' . $row->id . '" title="Edit"><i class="fas fa-edit"></i></button>';
                })
                ->rawColumns(['debit_account', 'credit_account', 'accountname',
                    'amount_formatted', 'status_badge', 'payment_badge', 'action'])
                ->make(true);
        }

        // Dropdown data for the form + filters
        $chartAccounts = ChartOfAccount::orderBy('account_head')->orderBy('account_name')->get();
        $accountList   = Account::latest()->get();
        $clients       = Client::where('status', 1)->select('id', 'name')->get();
        $vendors       = Vendor::where('status', 1)->select('id', 'name')->get();
        $petrolPumps   = PetrolPump::select('id', 'name')->get(); // adjust columns if needed

        return view('admin.journal-vouchers.index', compact('chartAccounts', 'accountList', 'clients', 'vendors', 'petrolPumps'));
    }

    /**
     * Summary info-boxes (respects the same date filters)
     */
    public function summary(Request $request)
    {
        // Base query with optional date range — cloned for each metric
        $range = function ($query) use ($request) {
            if ($request->filled('start_date')) {
                $endDate = $request->filled('end_date') ? $request->input('end_date') : now()->endOfDay();
                $query->whereBetween('date', [$request->input('start_date'), $endDate]);
            }
            return $query;
        };

        $base = JournalVoucher::query();
        $range($base);

        // Cancelled vouchers (status 0) are excluded from totals
        $totalDebit  = (clone $base)->where('dc', 'D')->where('status', '!=', 0)->sum('amount');
        $totalCredit = (clone $base)->where('dc', 'C')->where('status', '!=', 0)->sum('amount');
        $totalCount  = (clone $base)->where('dc', 'D')->distinct()->count('voucher_no');

        $todayDebit  = JournalVoucher::whereDate('date', today())->where('dc', 'D')->where('status', '!=', 0)->sum('amount');
        $todayCredit = JournalVoucher::whereDate('date', today())->where('dc', 'C')->where('status', '!=', 0)->sum('amount');

        return response()->json([
            'total_debit'  => number_format($totalDebit, 2),
            'total_credit' => number_format($totalCredit, 2),
            'net_balance'  => number_format($totalDebit - $totalCredit, 2),
            'today_debit'  => number_format($todayDebit, 2),
            'today_credit' => number_format($todayCredit, 2),
            'total_count'  => $totalCount,
        ]);
    }

    /**
     * Store: creates BOTH legs (debit + credit) inside one DB transaction
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'          => 'required|date',
            'journal_type'  => 'nullable|string|max:100',
            'ref'           => 'nullable|string|max:100',
            'payment_type'  => 'nullable|string|max:50',
            'account_id'    => 'nullable|exists:accounts,id',
            'clientid'      => 'nullable|exists:clients,id',
            'amount'        => 'required|numeric|min:0.01',
            'at_amount'     => 'nullable|numeric',
            'description'   => 'nullable|string',
            'fuel_bill_id'  => 'nullable|exists:fuel_bills,id',
            'program_id'    => 'nullable|exists:programs,id',
            // "type:id" format, e.g. vendor:5, petrol_pump:2, chart_of_account:11
            'debit_party'  => ['required', 'regex:/^(chart_of_account|client|vendor|petrol_pump):\d+$/'],
            'credit_party' => ['required', 'regex:/^(chart_of_account|client|vendor|petrol_pump):\d+$/'],
            // Vendor sequence numbers (only used when that leg's party is a vendor)
            'debit_vendor_sequence_number_id'  => 'nullable|exists:vendor_sequence_numbers,id',
            'credit_vendor_sequence_number_id' => 'nullable|exists:vendor_sequence_numbers,id',
        ]);

        $debit  = $this->resolveParty($validated['debit_party']);
        $credit = $this->resolveParty($validated['credit_party']);

        // Same party cannot be on both sides
        if (!$debit || !$credit || $debit == $credit) {
            return response()->json([
                'status'  => 422,
                'message' => 'Invalid debit/credit party, or both sides are the same party.',
            ], 422);
        }

        // Ownership check: a sequence number must belong to the vendor chosen on that side.
        // Returns null when the party is not a vendor OR the sequence is from another vendor.
        $debitSeq = null;
        if ($debit['type'] === 'vendor' && $request->filled('debit_vendor_sequence_number_id')) {
            $debitSeq = VendorSequenceNumber::where('id', $request->input('debit_vendor_sequence_number_id'))
                ->where('vendor_id', $debit['id'])
                ->value('id');
        }

        $creditSeq = null;
        if ($credit['type'] === 'vendor' && $request->filled('credit_vendor_sequence_number_id')) {
            $creditSeq = VendorSequenceNumber::where('id', $request->input('credit_vendor_sequence_number_id'))
                ->where('vendor_id', $credit['id'])
                ->value('id');
        }

        $voucherNo = DB::transaction(function () use ($validated, $debit, $credit, $debitSeq, $creditSeq) {
            $voucherNo = 'JV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

            $common = [
                'voucher_no'   => $voucherNo,
                'date'         => $validated['date'],
                'ref'          => $validated['ref'] ?? null,
                'payment_type' => $validated['payment_type'] ?? null,
                'journal_type' => $validated['journal_type'] ?? null,
                'tran_type'    => 'Journal',
                'amount'       => $validated['amount'],
                'at_amount'    => $validated['at_amount'] ?? $validated['amount'],
                'account_id'   => $validated['account_id'] ?? null,
                'client_id'    => $validated['clientid'] ?? null,
                'fuel_bill_id' => $validated['fuel_bill_id'] ?? null,
                'program_id'   => $validated['program_id'] ?? null,
                'description'  => $validated['description'] ?? null,
                'status'       => 1,
                'created_by'   => auth()->user()->name ?? 'system',
            ];

            // Line 1: DEBIT leg — party can be chart/client/vendor/pump,
            // vendor_sequence_number_id only set when this party is a vendor
            JournalVoucher::create($this->partyColumns($debit, $common)
                + ['dc' => 'D', 'vendor_sequence_number_id' => $debitSeq]);

            // Line 2: CREDIT leg — independent party + its own sequence
            JournalVoucher::create($this->partyColumns($credit, $common)
                + ['dc' => 'C', 'vendor_sequence_number_id' => $creditSeq]);

            return $voucherNo;
        });

        return response()->json([
            'status'     => 200,
            'message'    => 'Journal Voucher ' . $voucherNo . ' created successfully.',
            'voucher_no' => $voucherNo,
        ]);
    }

    /**
     * Edit: returns the debit leg + credit leg info for the form
     */
    public function edit($id)
    {
        $debit = JournalVoucher::with('creditEntry')->where('dc', 'D')->findOrFail($id);

        // Rebuild "type:id" values for both select boxes
        $debitParty  = $debit->party_type ? $debit->party_type . ':' . $debit->{$debit->party_type . '_id'} : '';
        $credit      = $debit->creditEntry;
        $creditParty = ($credit && $credit->party_type)
            ? $credit->party_type . ':' . $credit->{$credit->party_type . '_id'}
            : '';

        return response()->json([
            'id'           => $debit->id,
            'voucher_no'   => $debit->voucher_no,
            'date'         => optional($debit->date)->format('Y-m-d'),
            'journal_type' => $debit->journal_type,
            'ref'          => $debit->ref,
            'payment_type' => $debit->payment_type,
            'amount'       => (float) $debit->amount,
            'description'  => $debit->description,
            'debit_party'  => $debitParty,
            'credit_party' => $creditParty,
            'account_id'   => $debit->account_id,
            'fuel_bill_id' => $debit->fuel_bill_id,
            'program_id'   => $debit->program_id,
            'debit_vendor_sequence_number_id'  => $debit->vendor_sequence_number_id,
            'credit_vendor_sequence_number_id' => $debit->creditEntry?->vendor_sequence_number_id,
        ]);
    }


    /**
     * Update: updates BOTH legs of the voucher
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'date'          => 'required|date',
            'journal_type'  => 'nullable|string|max:100',
            'ref'           => 'nullable|string|max:100',
            'payment_type'  => 'nullable|string|max:50',
            'account_id'    => 'nullable|exists:accounts,id',
            'clientid'      => 'nullable|exists:clients,id',
            'amount'        => 'required|numeric|min:0.01',
            'at_amount'     => 'nullable|numeric',
            'description'   => 'nullable|string',
            'fuel_bill_id'  => 'nullable|exists:fuel_bills,id',
            'program_id'    => 'nullable|exists:programs,id',
            'debit_party'  => ['required', 'regex:/^(chart_of_account|client|vendor|petrol_pump):\d+$/'],
            'credit_party' => ['required', 'regex:/^(chart_of_account|client|vendor|petrol_pump):\d+$/'],
            'debit_vendor_sequence_number_id'  => 'nullable|exists:vendor_sequence_numbers,id',
            'credit_vendor_sequence_number_id' => 'nullable|exists:vendor_sequence_numbers,id',
        ]);

        $debit  = $this->resolveParty($validated['debit_party']);
        $credit = $this->resolveParty($validated['credit_party']);

        // Same party cannot be on both sides
        if (!$debit || !$credit || $debit == $credit) {
            return response()->json([
                'status'  => 422,
                'message' => 'Invalid debit/credit party, or both sides are the same party.',
            ], 422);
        }

        // Ownership check for both sides (same as store)
        $debitSeq = null;
        if ($debit['type'] === 'vendor' && $request->filled('debit_vendor_sequence_number_id')) {
            $debitSeq = VendorSequenceNumber::where('id', $request->input('debit_vendor_sequence_number_id'))
                ->where('vendor_id', $debit['id'])
                ->value('id');
        }

        $creditSeq = null;
        if ($credit['type'] === 'vendor' && $request->filled('credit_vendor_sequence_number_id')) {
            $creditSeq = VendorSequenceNumber::where('id', $request->input('credit_vendor_sequence_number_id'))
                ->where('vendor_id', $credit['id'])
                ->value('id');
        }

        $row = JournalVoucher::where('dc', 'D')->findOrFail($id);

        DB::transaction(function () use ($validated, $row, $debit, $credit, $debitSeq, $creditSeq) {
            $common = [
                'date'         => $validated['date'],
                'ref'          => $validated['ref'] ?? null,
                'payment_type' => $validated['payment_type'] ?? null,
                'journal_type' => $validated['journal_type'] ?? null,
                'amount'       => $validated['amount'],
                'at_amount'    => $validated['at_amount'] ?? $validated['amount'],
                'account_id'   => $validated['account_id'] ?? null,
                'client_id'    => $validated['clientid'] ?? null,
                'fuel_bill_id' => $validated['fuel_bill_id'] ?? null,
                'program_id'   => $validated['program_id'] ?? null,
                'description'  => $validated['description'] ?? null,
                'updated_by'   => auth()->user()->name ?? 'system',
            ];

            // DEBIT leg
            $row->update($this->partyColumns($debit, $common)
                + ['dc' => 'D', 'vendor_sequence_number_id' => $debitSeq]);

            // CREDIT leg
            JournalVoucher::where('voucher_no', $row->voucher_no)
                ->where('dc', 'C')
                ->update($this->partyColumns($credit, $common)
                    + ['dc' => 'C', 'vendor_sequence_number_id' => $creditSeq]);
        });

        return response()->json([
            'status'     => 200,
            'message'    => 'Journal Voucher ' . $row->voucher_no . ' updated successfully.',
            'voucher_no' => $row->voucher_no,
        ]);
    }

    /**
     * Destroy: cancels BOTH legs (status = 0) — never hard-delete accounting records
     */
    public function destroy($voucherNo)
    {
        JournalVoucher::where('voucher_no', $voucherNo)->update([
            'status'     => 0,
            'updated_by' => auth()->user()->name ?? 'system',
        ]);

        return response()->json(['status' => 200, 'message' => 'Voucher ' . $voucherNo . ' cancelled successfully.']);
    }

    /**
     * Bulk signatory update (mark checked / approved), same pattern as transactions
     */
    public function updateSignatory(Request $request)
    {
        $request->validate([
            'ids'    => 'required|array',
            'type'   => 'required|in:checked_by,approved_by',
            'action' => 'required|in:set,undo',
        ]);

        $value = $request->action === 'set' ? (auth()->user()->name ?? 'system') : null;

        JournalVoucher::whereIn('id', $request->ids)->update([$request->type => $value]);

        return response()->json([
            'status'  => 200,
            'message' => 'Records updated successfully.',
        ]);
    }

        public function print($voucherNo)
    {
        $entries = JournalVoucher::with(['account', 'chartOfAccount', 'client', 'vendor'])
            ->where('voucher_no', $voucherNo)
            ->orderBy('dc') 
            ->get();

        abort_if($entries->isEmpty(), 404);

        return view('admin.journal-vouchers.print', [
            'entries'    => $entries,
            'voucher'    => $entries->first(),
            'voucherNo'  => $voucherNo,
        ]);
    }

    /**
     * Parse "type:id" value (e.g. "vendor:5") into [type, id]
     * and verify the target model really exists.
     */
    private function resolveParty(?string $value): ?array
    {
        if (!$value || !str_contains($value, ':')) {
            return null;
        }

        [$type, $id] = explode(':', $value);

        $exists = match ($type) {
            'chart_of_account' => ChartOfAccount::whereKey($id)->exists(),
            'client'           => Client::whereKey($id)->exists(),
            'vendor'           => Vendor::whereKey($id)->exists(),
            'petrol_pump'      => PetrolPump::whereKey($id)->exists(),
            default            => false,
        };

        return $exists ? ['type' => $type, 'id' => (int) $id] : null;
    }

    /**
     * Build the column set for one voucher leg:
     * reset all party columns, then fill only the one in use.
     */
    private function partyColumns(array $party, array $common): array
    {
        $columns = array_merge($common, [
            'party_type'         => $party['type'],
            'chart_of_account_id' => null,
            'vendor_id'          => null,
            'petrol_pump_id'     => null,
        ]);

        $columns[$party['type'] . '_id'] = $party['id'];

        return $columns;
    }

    /**
     * AJAX: sequence numbers of a given vendor
     */
    public function vendorSequences($vendorId)
    {
        $sequences = VendorSequenceNumber::where('vendor_id', $vendorId)
            ->orderBy('id')
            ->get(['id', 'unique_id']);

        return response()->json($sequences);
    }

}