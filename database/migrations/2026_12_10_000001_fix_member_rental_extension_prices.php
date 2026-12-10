<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\RentalExtension;
use App\Models\Rental;

return new class extends Migration
{
    public function up(): void
    {
        // Nol-kan additional_price pada seluruh extension milik rental member
        $memberRentalIds = Rental::whereNotNull('member_id')->pluck('id');

        if ($memberRentalIds->isEmpty()) {
            return;
        }

        RentalExtension::whereIn('rental_id', $memberRentalIds)
            ->where('additional_price', '!=', 0)
            ->update(['additional_price' => 0]);

        $rentals = Rental::with(['payments'])
            ->whereIn('id', $memberRentalIds)
            ->where(function ($q) {
                $q->where('extra_amount', '!=', 0)
                  ->orWhereColumn('total_amount', '!=', 'fnb_amount');
            })
            ->get();

        foreach ($rentals as $rental) {
            $rental->rental_amount = 0;
            $rental->extra_amount  = 0;
            $rental->total_amount  = (float) $rental->fnb_amount;

            $paid = (float) $rental->payments()->sum('amount');
            $rental->paid_amount = $paid;

            if ($rental->ended_at) {
                if ($paid >= $rental->total_amount && ($paid > 0 || $rental->total_amount == 0)) {
                    $rental->status = 'paid';
                } elseif ($paid > 0) {
                    $rental->status = 'half_paid';
                } else {
                    $rental->status = 'finished';
                }
            }

            $rental->save();
        }
    }

    public function down(): void
    {
        // Data cleanup migration; no-op on rollback
    }
};
