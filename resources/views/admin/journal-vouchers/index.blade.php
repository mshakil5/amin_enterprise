@extends('admin.layouts.admin')

@section('content')
<section class="content pt-3">
    <div class="container-fluid">

        {{-- Page Header --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">
                <i class="fas fa-book mr-2 text-info"></i>Journal Voucher Management
            </h3>
            <button type="button" class="btn btn-info btn-sm" id="btn-show-form">
                <i class="fas fa-plus mr-1"></i> Add New Voucher
            </button>
        </div>

        {{-- Summary Info Boxes: Debit vs Credit totals --}}
        <div class="row mb-3" id="summary-boxes">
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-arrow-down"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Debit</span>
                        <span class="info-box-number" id="total-debit">0.00</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="info-box bg-danger">
                    <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Credit</span>
                        <span class="info-box-number" id="total-credit">0.00</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                {{-- Net Balance should always be 0.00 when books are balanced --}}
                <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-balance-scale"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Net Balance (D-C)</span>
                        <span class="info-box-number" id="net-balance">0.00</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="info-box bg-primary">
                    <span class="info-box-icon"><i class="fas fa-calendar-day"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Today Debit</span>
                        <span class="info-box-number" id="today-debit">0.00</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="info-box bg-secondary">
                    <span class="info-box-icon"><i class="fas fa-calendar-day"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Today Credit</span>
                        <span class="info-box-number" id="today-credit">0.00</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="info-box bg-warning">
                    <span class="info-box-icon"><i class="fas fa-list-ol"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Vouchers</span>
                        <span class="info-box-number" id="total-count">0</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Voucher Form Card (Double Entry: 1 Debit + 1 Credit) --}}
        <div class="card card-outline card-info mb-4" id="jv-form-card" style="display: none;">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-edit mr-1"></i>
                    <span id="form-title">Add New Journal Voucher</span>
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" id="btn-close-form">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="form-alert-container"></div>
                <form class="form-horizontal" id="jv-form">
                    {{ csrf_field() }}
                    {{-- Hidden: edit id + synced at_amount --}}
                    <input type="hidden" name="journal_voucher_id" id="journal_voucher_id" value="">
                    <input type="hidden" name="at_amount" id="at_amount" value="">

                    {{-- Row 1: Date, Voucher No (readonly), Journal Type, Reference --}}
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">
                                    Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="date" class="form-control form-control-sm" id="date" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">Voucher No</label>
                                {{-- Auto-generated on save; readonly --}}
                                <input type="text" name="voucher_no" class="form-control form-control-sm" id="voucher_no" placeholder="Auto" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">Journal Type</label>
                                <select class="form-control form-control-sm" id="journal_type" name="journal_type">
                                    <option value="">Select type</option>
                                    <option value="GENERAL">GENERAL</option>
                                    <option value="ADJUSTMENT">ADJUSTMENT</option>
                                    <option value="OPENING">OPENING</option>
                                    <option value="TRANSFER">TRANSFER</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">Reference</label>
                                <input type="text" name="ref" class="form-control form-control-sm" id="ref" placeholder="Enter reference">
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: THE DOUBLE ENTRY — Debit party / Credit party / Amount --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group" style="border-left:4px solid #28a745; padding-left:10px;">
                                <label class="font-weight-bold text-success" style="font-size:13px;">
                                    <i class="fas fa-arrow-down mr-1"></i>Debit Party <span class="text-danger">*</span>
                                </label>
                                <select class="form-control select2" id="debit_party" name="debit_party" required>
                                    <option value="">Select debit party</option>
                                    <optgroup label="Chart of Accounts">
                                        @foreach($chartAccounts as $account)
                                            <option value="chart_of_account:{{ $account->id }}">{{ $account->account_head }} — {{ $account->account_name }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Clients">
                                        @foreach($clients as $client)
                                            <option value="client:{{ $client->id }}">{{ $client->name }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Vendors">
                                        @foreach($vendors as $vendor)
                                            <option value="vendor:{{ $vendor->id }}">{{ $vendor->name }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Petrol Pumps">
                                        @foreach($petrolPumps as $pump)
                                            <option value="petrol_pump:{{ $pump->id }}">{{ $pump->name }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        {{-- Debit side: vendor sequence dropdown (visible only when debit party is a vendor) --}}
                        <div class="col-md-4" id="debit-seq-wrap" style="display:none;">
                            <div class="form-group" style="border-left:4px solid #28a745; padding-left:10px;">
                                <label class="font-weight-bold text-success" style="font-size:13px;">
                                    Debit Vendor Sequence <span class="text-danger">*</span>
                                </label>
                                <select class="form-control select2" id="debit_vendor_sequence_number_id"
                                        name="debit_vendor_sequence_number_id">
                                    <option value="">Select sequence</option>
                                </select>
                            </div>
                        </div>


                        <div class="col-md-4">
                            <div class="form-group" style="border-left:4px solid #dc3545; padding-left:10px;">
                                <label class="font-weight-bold text-danger" style="font-size:13px;">
                                    <i class="fas fa-arrow-up mr-1"></i>Credit Party <span class="text-danger">*</span>
                                </label>
                                <select class="form-control select2" id="credit_party" name="credit_party" required>
                                    <option value="">Select credit party</option>
                                    <optgroup label="Chart of Accounts">
                                        @foreach($chartAccounts as $account)
                                            <option value="chart_of_account:{{ $account->id }}">{{ $account->account_head }} — {{ $account->account_name }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Clients">
                                        @foreach($clients as $client)
                                            <option value="client:{{ $client->id }}">{{ $client->name }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Vendors">
                                        @foreach($vendors as $vendor)
                                            <option value="vendor:{{ $vendor->id }}">{{ $vendor->name }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Petrol Pumps">
                                        @foreach($petrolPumps as $pump)
                                            <option value="petrol_pump:{{ $pump->id }}">{{ $pump->name }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                        </div>

                        {{-- Credit side: vendor sequence dropdown (visible only when credit party is a vendor) --}}
                        <div class="col-md-4" id="credit-seq-wrap" style="display:none;">
                            <div class="form-group" style="border-left:4px solid #dc3545; padding-left:10px;">
                                <label class="font-weight-bold text-danger" style="font-size:13px;">
                                    Credit Vendor Sequence <span class="text-danger">*</span>
                                </label>
                                <select class="form-control select2" id="credit_vendor_sequence_number_id"
                                        name="credit_vendor_sequence_number_id">
                                    <option value="">Select sequence</option>
                                </select>
                            </div>
                        </div>


                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">
                                    Amount <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="amount" class="form-control form-control-sm" id="amount" placeholder="0.00" step="0.01" min="0.01" required>
                            </div>
                        </div>
                    </div>

                    {{-- Row 3: Payment Type, Account, Description --}}
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">Description</label>
                                <input type="text" name="description" class="form-control form-control-sm" id="description" placeholder="Enter description / narration">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size:13px;">Client</label>
                                <select class="form-control select2" id="clientid" name="clientid">
                                    <option value="">Select client</option>
                                    @foreach ($clients as $client)
                                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>



                    {{-- Form Actions --}}
                    <div class="row">
                        <div class="col-md-12 text-right">
                            <button type="button" class="btn btn-secondary btn-sm" id="btn-cancel-form">
                                <i class="fas fa-times mr-1"></i>Cancel
                            </button>
                            <button type="submit" class="btn btn-info btn-sm" id="btn-submit-form">
                                <i class="fas fa-save mr-1"></i>Save Voucher
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="card card-outline card-secondary mb-4">
            <div class="card-header py-2">
                <h3 class="card-title text-sm">
                    <i class="fas fa-filter mr-1"></i> Filter Options
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body py-3">
                <form class="form-inline" id="filter-form" role="form">
                    <div class="form-group mx-sm-2">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                            </div>
                            <input type="date" class="form-control" name="start_date" id="filter_start_date">
                        </div>
                    </div>
                    <div class="form-group mx-sm-2">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                            </div>
                            <input type="date" class="form-control" name="end_date" id="filter_end_date">
                        </div>
                    </div>
                    <div class="form-group mx-sm-2">
                        <input type="text" class="form-control form-control-sm" name="voucher_no" id="filter_voucher_no" placeholder="Voucher No" style="width:160px;">
                    </div>
                    {{-- Debit account filter --}}
                    <div class="form-group mx-sm-2">
                        <select class="form-control form-control-sm select2" name="debit_account_id" id="filter_debit_account_id" style="width: 200px;">
                            <option value="">All Debit Accounts</option>
                            @foreach ($chartAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    {{-- Credit account filter --}}
                    <div class="form-group mx-sm-2">
                        <select class="form-control form-control-sm select2" name="credit_account_id" id="filter_credit_account_id" style="width: 200px;">
                            <option value="">All Credit Accounts</option>
                            @foreach ($chartAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mx-sm-2">
                        <select class="form-control form-control-sm select2" name="debit_party" id="filter_debit_party" style="width: 220px;">
                            <option value="">All Debit Parties</option>
                            <optgroup label="Chart of Accounts">
                                @foreach($chartAccounts as $account)
                                    <option value="chart_of_account:{{ $account->id }}">{{ $account->account_name }} ({{ $account->serial }})</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Clients">
                                @foreach($clients as $client)
                                    <option value="client:{{ $client->id }}">{{ $client->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Vendors">
                                @foreach($vendors as $vendor)
                                    <option value="vendor:{{ $vendor->id }}">{{ $vendor->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Petrol Pumps">
                                @foreach($petrolPumps as $pump)
                                    <option value="petrol_pump:{{ $pump->id }}">{{ $pump->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <div class="form-group mx-sm-2">
                        <select class="form-control form-control-sm select2" name="credit_party" id="filter_credit_party" style="width: 220px;">
                            <option value="">All Debit Parties</option>
                            <optgroup label="Chart of Accounts">
                                @foreach($chartAccounts as $account)
                                    <option value="chart_of_account:{{ $account->id }}">{{ $account->account_name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Clients">
                                @foreach($clients as $client)
                                    <option value="client:{{ $client->id }}">{{ $client->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Vendors">
                                @foreach($vendors as $vendor)
                                    <option value="vendor:{{ $vendor->id }}">{{ $vendor->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Petrol Pumps">
                                @foreach($petrolPumps as $pump)
                                    <option value="petrol_pump:{{ $pump->id }}">{{ $pump->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>



                    {{-- Status filter --}}
                    <div class="form-group mx-sm-2">
                        <select class="form-control form-control-sm" name="status" id="filter_status" style="width: 140px;">
                            <option value="all">All Status</option>
                            <option value="1">Processing</option>
                            <option value="2">Hold</option>
                            <option value="3">Completed</option>
                            <option value="0">Cancelled</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search mr-1"></i>Search
                    </button>
                    <button type="button" class="btn btn-default btn-sm" id="btn-reset-filter">
                        <i class="fas fa-redo mr-1"></i>Reset
                    </button>
                </form>
            </div>
        </div>

        {{-- Voucher Table Card --}}
        <div class="card card-info card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-table mr-1"></i> Journal Voucher Records
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">

                {{-- Export Buttons --}}
                <div class="px-3 pt-3 pb-2">
                    <button class="btn btn-sm btn-secondary" id="btn-copy"><i class="fas fa-copy"></i> Copy</button>
                    <button class="btn btn-sm btn-success" id="btn-csv"><i class="fas fa-file-csv"></i> CSV</button>
                    <button class="btn btn-sm btn-primary" id="btn-excel"><i class="fas fa-file-excel"></i> Excel</button>
                    <button class="btn btn-sm btn-danger" id="btn-pdf"><i class="fas fa-file-pdf"></i> PDF</button>
                    <button class="btn btn-sm btn-dark" id="btn-print"><i class="fas fa-print"></i> Print</button>
                    <span class="mr-2 text-muted" style="font-size:13px;">
                        <b><span id="selected-count">0</span></b> selected
                    </span>
                    <button class="btn btn-sm btn-warning ml-2" id="btn-mark-checked">
                        <i class="fas fa-check-circle"></i> Mark Checked
                    </button>
                    <button class="btn btn-sm btn-success ml-2" id="btn-mark-approved" style="display:none;">
                        <i class="fas fa-thumbs-up"></i> Mark Approved
                    </button>
                </div>

                {{-- Bulk Action Buttons --}}
                <div class="px-3 pb-2 d-flex align-items-center" id="bulk-actions" style="display: none;">
                    <button class="btn btn-sm btn-outline-warning ml-2" id="btn-undo-checked" style="display: none;">
                        <i class="fas fa-times-circle"></i> Undo Checked
                    </button>
                    <button class="btn btn-sm btn-outline-success ml-2" id="btn-undo-approved" style="display: none;">
                        <i class="fas fa-times-circle"></i> Undo Approved
                    </button>
                </div>

                <div class="table-responsive">
                    <table id="jvTBL" class="table table-bordered table-striped table-sm mb-0" style="font-size:12px;">
                        <thead>
                            <tr class="bg-dark text-white text-center">
                                <th style="width:40px"><input type="checkbox" id="select_all"></th>
                                <th style="width:40px">#</th>
                                <th style="width:90px">Date</th>
                                <th style="width:150px">Voucher No</th>
                                <th style="width:170px">Debit Account</th>
                                <th style="width:170px">Credit Account</th>
                                <th style="width:100px">Reference</th>
                                <th>Description</th>
                                <th style="width:90px">Type</th>
                                <th style="width:120px">Amount</th>
                                <th style="width:100px">Status</th>
                                <th style="width:130px">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</section>
@endsection

@section('style')
<style>
    /* =============================================
       SELECT2 STYLING (same as equity page)
       ============================================= */
    .select2-container { width: 100% !important; display: inline-block; }
    .select2-container--default .select2-selection--single {
        border: 1px solid #ced4da; border-radius: 0.25rem;
        height: 31px !important; padding: 0 10px; background-color: #fff;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-left: 0; padding-right: 20px; line-height: 29px !important;
        font-size: 13px; color: #495057;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 29px !important; width: 20px; right: 6px; top: 1px;
    }
    .select2-container--default:hover .select2-selection--single { border-color: #adb5bd; }
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #17a2b8; box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25); outline: none;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #6c757d; font-size: 13px;
    }
    .select2-dropdown {
        border: 1px solid #ced4da; border-radius: 0.25rem;
        margin-top: 1px; box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
    }
    .select2-container--default .select2-search--dropdown { padding: 8px; }
    .select2-container--default .select2-search--dropdown .select2-search__field {
        border: 1px solid #ced4da; border-radius: 0.25rem; padding: 4px 10px;
        font-size: 13px; height: 31px; outline: none;
    }
    .select2-container--default .select2-search--dropdown .select2-search__field:focus {
        border-color: #17a2b8; box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
    }
    .select2-container--default .select2-results__option {
        padding: 6px 12px; font-size: 13px; color: #495057;
    }
    .select2-container--default .select2-results__option:hover,
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #17a2b8; color: #fff;
    }
    .select2-container--default .select2-results__option[aria-selected=true] {
        background-color: #e9ecef; color: #495057;
    }

    /* =============================================
       OTHER STYLING
       ============================================= */
    .info-box .info-box-number { font-size: 16px !important; }
    #jv-form-card { border-left: 4px solid #17a2b8; transition: all 0.3s ease; }
    #jv-form-card.edit-mode { border-left-color: #6f42c1; }
    .form-control-sm:focus {
        border-color: #17a2b8; box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
    }
    .btn-action { padding: 2px 8px; font-size: 11px; margin-right: 3px; }
    #jv-form .form-group { margin-bottom: 10px; }
    #jv-form label { margin-bottom: 4px; }
</style>
@endsection

@section('script')
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<script>
 $(document).ready(function() {

    // =============================================
    // VARIABLES
    // =============================================
    var chartUrl     = "{{ URL::to('/admin/journal-vouchers') }}";
    var summaryUrl   = "{{ route('admin.journal-vouchers.summary') }}";
    var bulkUpdateUrl = "{{ route('admin.journal-vouchers.updateSignatory') }}";
    var isEditMode   = false;
    var editingId    = null;

    // =============================================
    // SELECT2 INITIALIZATION
    // =============================================
    function initSelect2() {
        $('.select2').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    width: '100%',
                    allowClear: true,
                    placeholder: $(this).find('option:first').text(),
                    minimumResultsForSearch: 10,
                    dropdownAutoWidth: false
                });
            }
        });
    }
    initSelect2();

    // =============================================
    // LOAD SUMMARY (Debit vs Credit boxes)
    // =============================================
    function loadSummary() {
        $.ajax({
            url: summaryUrl,
            type: 'GET',
            data: {
                start_date: $('#filter_start_date').val(),
                end_date: $('#filter_end_date').val()
            },
            success: function(response) {
                $('#total-debit').text(response.total_debit);
                $('#total-credit').text(response.total_credit);
                $('#today-debit').text(response.today_debit);
                $('#today-credit').text(response.today_credit);
                $('#total-count').text(response.total_count);

                // Net Balance: 0.00 = books balanced; color by sign
                var $netEl = $('#net-balance');
                $netEl.text(response.net_balance);
                $netEl.removeClass('text-danger text-success');

                var netVal = parseFloat(response.net_balance.replace(/,/g, ''));
                if (netVal < 0) {
                    $netEl.addClass('text-danger');
                } else {
                    $netEl.addClass('text-success');
                }
            }
        });
    }
    loadSummary();

    // =============================================
    // DATATABLE INITIALIZATION
    // =============================================
    var jvTBL = $('#jvTBL').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: chartUrl,
            type: 'GET',
            data: function(d) {
                d.start_date        = $('#filter_start_date').val();
                d.end_date          = $('#filter_end_date').val();
                d.voucher_no        = $('#filter_voucher_no').val();
                d.debit_party  = $('#filter_debit_party').val();
                d.credit_party = $('#filter_credit_party').val();
                d.status            = $('#filter_status').val();
            }
        },
        deferRender: true,
        pageLength: 100,
        dom: 'Bfrtip',
        buttons: [
            { extend: 'copy',  className: 'btn btn-sm btn-secondary', text: '<i class="fas fa-copy"></i> Copy' },
            { extend: 'csv',   className: 'btn btn-sm btn-success',   text: '<i class="fas fa-file-csv"></i> CSV' },
            { extend: 'excel', className: 'btn btn-sm btn-primary',   text: '<i class="fas fa-file-excel"></i> Excel' },
            { extend: 'pdf',   className: 'btn btn-sm btn-danger',    text: '<i class="fas fa-file-pdf"></i> PDF' },
            { extend: 'print', className: 'btn btn-sm btn-dark',      text: '<i class="fas fa-print"></i> Print' }
        ],
        columns: [
            {
                // Checkbox column: shows checked_by name + undo button if set
                data: null, orderable: false, searchable: false, className: 'text-center',
                render: function(data, type, row) {
                    let isChecked = row.checked_by ? 'checked' : '';
                    let undoBtn = row.checked_by
                        ? '<button type="button" class="btn btn-xs btn-link p-0 ml-1 undo-single-btn" data-id="'+row.id+'" data-type="checked_by" title="Undo Checked"><i class="fas fa-undo text-warning" style="font-size:11px;"></i></button>'
                        : '';
                    let nameDiv = row.checked_by
                        ? '<div class="text-muted mt-1" style="font-size: 10px; line-height: 1.2;">'+row.checked_by+'</div>'
                        : '';
                    return '<div class="d-flex justify-content-center align-items-center"><input type="checkbox" class="row-select" data-id="'+row.id+'" '+isChecked+'>'+undoBtn+'</div>'+nameDiv;
                }
            },
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'date', name: 'date', render: function(data) { return data ? dayjs(data).format('DD-MM-YYYY') : ''; } },
            { data: 'voucher_no', name: 'voucher_no', className: 'text-center font-weight-bold' },
            { data: 'debit_account', name: 'debit_account', className: 'text-left' },
            { data: 'credit_account', name: 'credit_account', className: 'text-left' },
            { data: 'ref', name: 'ref', className: 'text-center' },
            { data: 'description', name: 'description', className: 'text-left' },
            { data: 'journal_type', name: 'journal_type', className: 'text-center' },
            { data: 'amount_formatted', name: 'amount', className: 'text-right' },
            { data: 'status_badge', name: 'status', orderable: false, className: 'text-center' },
            {
                // Action: Edit + Print (Cancel only while active)
                data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center',
                render: function(data, type, row) {
                    let buttons = '';
                    buttons += '<button type="button" class="btn btn-warning btn-action edit-btn" data-id="' + row.id + '" title="Edit">';
                    buttons += '<i class="fas fa-edit"></i></button>';

                    let printUrl = "{{ route('admin.journal-vouchers.print', ['voucherNo' => '__voucher__']) }}".replace('__voucher__', row.voucher_no);
                    buttons += '<a href="' + printUrl + '" target="_blank" class="btn btn-success btn-action" title="Print">';
                    buttons += '<i class="fas fa-print"></i></a>';

                    if (row.status == 1 || row.status == 2) {
                        buttons += '<button type="button" class="btn btn-danger btn-action cancel-btn" data-voucher="' + row.voucher_no + '" title="Cancel Voucher">';
                        buttons += '<i class="fas fa-times"></i></button>';
                    }
                    return buttons;
                }
            }
        ],
        order: [[1, 'desc']],
        language: {
            search: "",
            searchPlaceholder: "Search...",
            emptyTable: "No journal vouchers found",
            zeroRecords: "No matching records found"
        },
        drawCallback: function() { loadSummary(); }
    });

    // Hide default export buttons, bind the custom ones
    $('.dt-buttons').hide();
    $('#btn-copy').on('click',  function() { jvTBL.button(0).trigger(); });
    $('#btn-csv').on('click',   function() { jvTBL.button(1).trigger(); });
    $('#btn-excel').on('click', function() { jvTBL.button(2).trigger(); });
    $('#btn-pdf').on('click',   function() { jvTBL.button(3).trigger(); });
    $('#btn-print').on('click', function() { jvTBL.button(4).trigger(); });

    // =============================================
    // FILTER FORM
    // =============================================
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        jvTBL.ajax.reload();
    });

    $('#btn-reset-filter').on('click', function() {
        $('#filter_start_date').val('');
        $('#filter_end_date').val('');
        $('#filter_voucher_no').val('');
        $('#filter_debit_account_id').val('').trigger('change');
        $('#filter_credit_account_id').val('').trigger('change');
        $('#filter_status').val('all');
        jvTBL.ajax.reload();
    });

    // =============================================
    // BULK CHECKBOX & SIGNATORY LOGIC
    // =============================================
    var selectedIds = [];

    $('#select_all').on('click', function() {
        var rows = jvTBL.rows({ 'search': 'applied' }).nodes();
        $('input.row-select', rows).prop('checked', this.checked);
        updateSelectedIds();
    });

    $(document).on('change', '.row-select', function() {
        updateSelectedIds();
    });

    function updateSelectedIds() {
        selectedIds = [];
        $('.row-select:checked').each(function() {
            selectedIds.push($(this).data('id'));
        });

        if (selectedIds.length > 0) {
            $('#bulk-actions').show();
            $('#selected-count').text(selectedIds.length);
            $('#btn-mark-approved').show();
        } else {
            $('#bulk-actions').hide();
            $('#btn-mark-approved').hide();
        }
    }

    $('#btn-mark-checked').on('click',   function() { processBulkSignatory('checked_by', 'set'); });
    $('#btn-undo-checked').on('click',   function() { processBulkSignatory('checked_by', 'undo'); });
    $('#btn-mark-approved').on('click',  function() { processBulkSignatory('approved_by', 'set'); });
    $('#btn-undo-approved').on('click',  function() { processBulkSignatory('approved_by', 'undo'); });

    function processBulkSignatory(type, action) {
        if (selectedIds.length === 0) return;

        var btnId = action === 'set'
            ? (type === 'checked_by' ? '#btn-mark-checked' : '#btn-mark-approved')
            : (type === 'checked_by' ? '#btn-undo-checked' : '#btn-undo-approved');

        var btn = $(btnId);
        var originalHtml = btn.html();
        var btnText = action === 'set' ? 'Processing...' : 'Undoing...';
        btn.html('<i class="fas fa-spinner fa-spin"></i> ' + btnText).prop('disabled', true);

        $.ajax({
            url: bulkUpdateUrl,
            type: 'POST',
            data: {
                ids: selectedIds,
                type: type,
                action: action,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.status === 200) {
                    showToast(response.message, 'success');
                    selectedIds = [];
                    $('#bulk-actions').hide();
                    $('#select_all').prop('checked', false);
                    jvTBL.ajax.reload(null, false);
                } else {
                    showToast('Unexpected response from server.', 'error');
                }
            },
            error: function(xhr) {
                var errorMsg = 'Error updating records.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                showToast(errorMsg, 'error');
            },
            complete: function() {
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    }

    // Single-row undo button next to the checkbox
    $('#jvTBL').on('click', '.undo-single-btn', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var type = $(this).data('type');

        if (!confirm('Are you sure you want to undo this action?')) return;

        $.ajax({
            url: bulkUpdateUrl,
            type: 'POST',
            data: {
                ids: [id],
                type: type,
                action: 'undo',
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.status === 200) {
                    showToast(response.message, 'success');
                    jvTBL.ajax.reload(null, false);
                }
            },
            error: function() {
                showToast('Error undoing record', 'error');
            }
        });
    });

    // =============================================
    // CANCEL VOUCHER (status = 0 on both legs)
    // =============================================
    $('#jvTBL').on('click', '.cancel-btn', function() {
        var voucherNo = $(this).data('voucher');
        if (!confirm('Cancel voucher ' + voucherNo + '? This affects BOTH debit and credit entries.')) return;

        $.ajax({
            url: chartUrl + '/' + voucherNo,
            type: 'DELETE',
            data: { _token: $('meta[name="csrf-token"]').attr('content') },
            success: function(response) {
                if (response.status === 200) {
                    showToast(response.message, 'success');
                    jvTBL.ajax.reload(null, false);
                }
            },
            error: function(xhr) {
                showToast(xhr.responseJSON?.message || 'Error cancelling voucher', 'error');
            }
        });
    });

    // =============================================
    // FORM SHOW/HIDE
    // =============================================
    $('#btn-show-form').on('click', function() {
        resetForm();
        isEditMode = false;
        editingId = null;
        $('#form-title').text('Add New Journal Voucher');
        $('#btn-submit-form').html('<i class="fas fa-save mr-1"></i>Save Voucher');
        $('#jv-form-card').removeClass('edit-mode').slideDown(300);
        $('html, body').animate({ scrollTop: $('#jv-form-card').offset().top - 100 }, 300);
    });

    $('#btn-close-form, #btn-cancel-form').on('click', function() {
        $('#jv-form-card').slideUp(300);
        setTimeout(function() { resetForm(); }, 300);
    });

    // =============================================
    // EDIT BUTTON CLICK
    // =============================================
    $('#jvTBL').on('click', '.edit-btn', function(e) {
        e.preventDefault();
        var id = $(this).data('id');

        $.ajax({
            url: chartUrl + '/' + id + '/edit',
            type: 'GET',
            beforeSend: function(request) {
                return request.setRequestHeader('X-CSRF-Token', $("meta[name='csrf-token']").attr('content'));
            },
            success: function(response) {
                isEditMode = true;
                editingId = id;

                $('#form-title').text('Edit Voucher - ' + (response.voucher_no || 'ID: ' + response.id));
                $('#btn-submit-form').html('<i class="fas fa-save mr-1"></i>Update Voucher');
                $('#jv-form-card').addClass('edit-mode').slideDown(300);

                // Populate form fields
                $('#journal_voucher_id').val(response.id);
                $('#voucher_no').val(response.voucher_no || '');
                $('#date').val(response.date || '');
                $('#ref').val(response.ref || '');
                $('#amount').val(response.amount || '');
                $('#at_amount').val(response.amount || '');
                $('#description').val(response.description || '');
                $('#journal_type').val(response.journal_type || '');

                // Populate parties, then handle sequence dropdowns
                $('#debit_party').val(response.debit_party || '').trigger('change');
                $('#credit_party').val(response.credit_party || '').trigger('change');

                // After the change handlers load options, preselect the saved sequence
                // (small delay lets the AJAX in handlePartyChange finish first)
                if (response.debit_party && response.debit_party.indexOf('vendor:') === 0) {
                    loadVendorSequences('debit', response.debit_party.split(':')[1], response.debit_vendor_sequence_number_id);
                }
                if (response.credit_party && response.credit_party.indexOf('vendor:') === 0) {
                    loadVendorSequences('credit', response.credit_party.split(':')[1], response.credit_vendor_sequence_number_id);
                }



                $('#clientid').val(response.client_id || '').trigger('change');

                $('html, body').animate({ scrollTop: $('#jv-form-card').offset().top - 100 }, 300);
            },
            error: function() {
                showToast('Error loading voucher data', 'error');
            }
        });
    });

    // =============================================
    // AMOUNT CHANGE - UPDATE at_amount
    // =============================================
    $(document).on('input', '#amount', function() {
        $('#at_amount').val($(this).val());
    });

    // =============================================
    // FORM SUBMISSION (store / update)
    // =============================================
    $('#jv-form').on('submit', function(e) {
        e.preventDefault();

        // Client-side double-entry check: both accounts must be chosen and differ
        var debitParty  = $('#debit_party').val();
        var creditParty = $('#credit_party').val();
        if (debitParty && creditParty && debitParty === creditParty) {
            showFormAlert('Debit and Credit party cannot be the same.', 'danger');
            return;
        }


        // Sync at_amount before submit
        $('#at_amount').val($('#amount').val());

        var formData = $(this).serialize();
        var url, method;

        if (isEditMode && editingId) {
            url = chartUrl + '/' + editingId;
            method = 'PUT';
        } else {
            url = chartUrl;
            method = 'POST';
        }

        var btn = $('#btn-submit-form');
        var originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin mr-1"></i>Saving...').prop('disabled', true);

        $.ajax({
            url: url,
            type: method,
            data: formData,
            beforeSend: function(request) {
                return request.setRequestHeader('X-CSRF-Token', $("meta[name='csrf-token']").attr('content'));
            },
            success: function(response) {
                if (response.status === 200) {
                    showToast(response.message, 'success');
                    $('#jv-form-card').slideUp(300);
                    setTimeout(function() {
                        resetForm();
                        jvTBL.ajax.reload();
                    }, 300);
                } else if (response.status === 303) {
                    showFormAlert(response.message, 'warning');
                }
            },
            error: function(xhr) {
                if (xhr.status === 419) {
                    showToast('Session expired. Please refresh the page.', 'error');
                    return;
                }
                var message = 'Error saving voucher';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var errors = Object.values(xhr.responseJSON.errors).flat();
                    message = errors.join(', ');
                }
                showFormAlert(message, 'danger');
            },
            complete: function() {
                btn.html(originalText).prop('disabled', false);
            }
        });
    });

    // =============================================
    // RESET FORM
    // =============================================
    function resetForm() {
        $('#jv-form')[0].reset();
        $('#journal_voucher_id').val('');
        $('#voucher_no').val('');
        $('#date').val('{{ date("Y-m-d") }}');
        isEditMode = false;
        editingId = null;

        // Reset select2 dropdowns 
        $('#debit_party').val('').trigger('change');
        $('#credit_party').val('').trigger('change');
        $('#client_id').val('').trigger('change');

        $('#form-title').text('Add New Journal Voucher');
        $('#btn-submit-form').html('<i class="fas fa-save mr-1"></i>Save Voucher');
        $('#jv-form-card').removeClass('edit-mode');

        $('#debit-seq-wrap, #credit-seq-wrap').hide();
        $('#debit_vendor_sequence_number_id').val('').trigger('change');
        $('#credit_vendor_sequence_number_id').val('').trigger('change');

        // Clear alerts
        $('#form-alert-container').html('');
    }

    // =============================================
    // ALERT / TOAST FUNCTIONS
    // =============================================
    function showFormAlert(message, type) {
        type = type || 'warning';
        var icons = {
            success: 'fas fa-check-circle',
            warning: 'fas fa-exclamation-triangle',
            danger:  'fas fa-exclamation-circle',
            info:    'fas fa-info-circle'
        };
        var alertHtml = '<div class="alert alert-' + type + ' alert-dismissible fade show py-2" role="alert">';
        alertHtml += '<i class="' + icons[type] + ' mr-2"></i>' + message;
        alertHtml += '<button type="button" class="close" data-dismiss="alert">&times;</button>';
        alertHtml += '</div>';
        $('#form-alert-container').html(alertHtml);

        setTimeout(function() {
            $('#form-alert-container .alert').alert('close');
        }, 5000);
    }

    function showToast(message, type) {
        type = type || 'info';
        var icons = {
            success: 'fas fa-check-circle',
            error:   'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info:    'fas fa-info-circle'
        };
        var bg = {
            success: 'bg-success',
            error:   'bg-danger',
            warning: 'bg-warning',
            info:    'bg-info'
        };

        var toastHtml = '<div class="toast-container position-fixed top-0 right-0 p-3" style="z-index:9999;">';
        toastHtml += '<div class="toast show ' + bg[type] + ' text-white" role="alert" style="min-width:300px;">';
        toastHtml += '<div class="toast-header ' + bg[type] + ' text-white border-0" style="font-size:12px;">';
        toastHtml += '<i class="' + icons[type] + ' mr-2"></i>';
        toastHtml += '<strong class="mr-auto">' + type.charAt(0).toUpperCase() + type.slice(1) + '</strong>';
        toastHtml += '<button type="button" class="ml-2 mb-1 close text-white" data-dismiss="toast">&times;</button>';
        toastHtml += '</div>';
        toastHtml += '<div class="toast-body" style="font-size:12px;">' + message + '</div>';
        toastHtml += '</div></div>';

        $('body').append(toastHtml);
        setTimeout(function() {
            $('.toast-container').remove();
        }, 4000);
    }

    // =============================================
    // VENDOR SEQUENCE LOGIC (per party side)
    // =============================================
    var seqUrl = "{{ route('admin.journal-vouchers.vendorSequences', ['vendor' => '__VENDOR__']) }}";

    // Load sequence options for a vendor and (optionally) preselect one
    function loadVendorSequences(side, vendorId, selectedId) {
        var $select = $('#' + side + '_vendor_sequence_number_id');
        $select.empty().append('<option value="">Select sequence</option>');

        $.getJSON(seqUrl.replace('__VENDOR__', vendorId), function (list) {
            $.each(list, function (i, seq) {
                $select.append(
                    '<option value="' + seq.id + '">' + (seq.unique_id || ('#' + seq.id)) + '</option>'
                );
            });
            if (selectedId) {
                $select.val(selectedId).trigger('change');
            }
        });
    }

    // Show/hide + reload sequence dropdown whenever a party select changes
    function handlePartyChange(side) {
        var value = $('#' + side + '_party').val();            // e.g. "vendor:5"
        var isVendor = value && value.indexOf('vendor:') === 0;

        if (isVendor) {
            $('#debit-seq-wrap, #credit-seq-wrap').hide();      // hide both first
            $('#' + side + '-seq-wrap').show();
            loadVendorSequences(side, value.split(':')[1], null);
        } else {
            $('#' + side + '-seq-wrap').hide();
            // Clear the hidden select so stale values are never submitted
            $('#' + side + '_vendor_sequence_number_id').val('').trigger('change');
        }
    }

    $('#debit_party').on('change',  function() { handlePartyChange('debit'); });
    $('#credit_party').on('change', function() { handlePartyChange('credit'); });




});
</script>
@endsection