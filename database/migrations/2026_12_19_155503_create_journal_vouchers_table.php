<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('journal_vouchers', function (Blueprint $table) {
            $table->id();
            $table->date('date')->nullable();
            $table->string('ref')->nullable();
            $table->string('voucher_no')->nullable();
            $table->index('voucher_no');
            $table->string('tran_id')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('journal_type')->nullable();
            $table->string('tran_type')->nullable();
            $table->char('dc', 1)->nullable()->comment('D=debit, C=credit');
            
            $table->string('party_type', 50)->nullable()
                ->comment('chart_of_account, client, vendor, petrol_pump');

            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('at_amount', 15, 2)->default(0);
            $table->unsignedBigInteger('client_id')->nullable();
            $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->foreign('vendor_id')->references('id')->on('vendors')->nullOnDelete();
            $table->unsignedBigInteger('fuel_bill_id')->nullable();
            $table->foreign('fuel_bill_id')->references('id')->on('fuel_bills')->nullOnDelete();
            $table->unsignedBigInteger('program_id')->nullable();
            $table->foreign('program_id')->references('id')->on('programs')->nullOnDelete();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->foreign('account_id')->references('id')->on('accounts')->nullOnDelete();
            $table->unsignedBigInteger('chart_of_account_id')->nullable();
            $table->foreign('chart_of_account_id')->references('id')->on('chart_of_accounts')->nullOnDelete();
            $table->unsignedBigInteger('petrol_pump_id')->nullable();
            $table->foreign('petrol_pump_id')->references('id')->on('petrol_pumps')->onDelete('cascade');
            $table->longText('description')->nullable();
            $table->string('checked_by')->nullable();
            $table->string('approved_by')->nullable();
            // 0=cancel, 1=new/processing, 2=hold, 3=complete 
            $table->tinyInteger('status')->default(1);
            $table->string('updated_by')->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_vouchers');
    }
};