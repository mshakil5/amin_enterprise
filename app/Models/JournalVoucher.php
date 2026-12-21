<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JournalVoucher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'voucher_no', 'date', 'ref', 'tran_id', 'payment_type',
        'journal_type', 'tran_type', 'dc', 'party_type', 'amount', 'at_amount', 'vendor_sequence_number_id',
        'client_id', 'transaction_id', 'vendor_id', 'fuel_bill_id',
        'program_id', 'account_id', 'chart_of_account_id', 'petrol_pump_id',
        'description', 'status', 'updated_by', 'created_by', 'checked_by', 'approved_by',
    ];

    protected $casts = [
        'date'      => 'date:Y-m-d',
        'amount'    => 'decimal:2',
        'at_amount' => 'decimal:2',
        'status'    => 'integer',
    ];

    public function vendorSequenceNumber()
    {
        return $this->belongsTo(VendorSequenceNumber::class);
    }

    public function creditEntry()
    {
        return $this->hasOne(self::class, 'voucher_no', 'voucher_no')->where('dc', 'C');
    }

    public function getPartyNameAttribute()
    {
        return match ($this->party_type) {
            'client'      => $this->client?->name,
            'vendor'      => $this->vendor?->name,
            'petrol_pump' => $this->petrolPump?->name, // adjust if column is not "name"
            default       => $this->chartOfAccount?->account_name,
        };
    }

    public function petrolPump()
    {
        return $this->belongsTo(PetrolPump::class);
    }

    
    public function entries()
    {
        return $this->hasMany(self::class, 'voucher_no', 'voucher_no');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function chartOfAccount()
    {
        return $this->belongsTo(ChartOfAccount::class);
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function fuelBill()
    {
        return $this->belongsTo(FuelBill::class);
    }
}