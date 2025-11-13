<?php

namespace App\Services\Api\V1;

use App\Models\Order;

class InvoiceService
{
    /**
     * Generate a unique invoice number for an order.
     */
    public function generateInvoiceNumber(int $outletId): string
    {
        $prefix = 'JL';
        $date = now()->format('ymd'); // Use ymd instead of Ymd for 2-digit year

        // Get all orders for today for this outlet that match the invoice pattern
        $todayOrders = Order::where('outlet_id', $outletId)
            ->whereDate('created_at', today())
            ->pluck('invoice_no')
            ->filter(function ($invoiceNo) use ($date) {
                // Only include invoices that match the expected pattern for today
                return preg_match('/^JL-' . $date . '\d{4}$/', $invoiceNo);
            });

        $maxSequence = 0;
        foreach ($todayOrders as $invoiceNo) {
            // Extract sequence from invoice number (format: JL-YYMMDDXXXX)
            if (preg_match('/^JL-' . $date . '(\d{4})$/', $invoiceNo, $matches)) {
                $sequence = intval($matches[1]);
                if ($sequence > $maxSequence) {
                    $maxSequence = $sequence;
                }
            }
        }

        $newSequence = $maxSequence + 1;

        return sprintf('%s-%s%04d', $prefix, $date, $newSequence);
    }
}
