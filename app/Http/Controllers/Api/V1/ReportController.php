<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Models\Outlet;
use App\Support\ResponseJson;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ReportController extends Controller
{
    use AuthorizesRequests, ResponseJson;

    /**
     * Get transaction report for the outlet.
     */
    public function transactions(Request $request, Outlet $outlet): JsonResponse
    {
        try {
            $this->authorize('viewAny', [Order::class, $outlet]);

            // Get filter parameters
            $statusPesanan = $request->input('status_pesanan');
            $statusPembayaran = $request->input('status_pembayaran');
            $tanggalMulai = $request->input('tanggal_mulai');
            $tanggalAkhir = $request->input('tanggal_akhir');

            $query = Order::where('outlet_id', $outlet->id)
                ->with(['items.serviceVariant', 'customer', 'outlet']);

            // Filter berdasarkan status pesanan
            if ($statusPesanan && $statusPesanan !== 'semua') {
                $validStatuses = [
                    Order::STATUS_ANTRIAN,
                    Order::STATUS_PROSES,
                    Order::STATUS_SIAP_DIAMBIL,
                    Order::STATUS_SELESAI,
                    Order::STATUS_BATAL
                ];

                if (in_array($statusPesanan, $validStatuses)) {
                    $query->where('status', $statusPesanan);
                }
            }

            // Filter berdasarkan status pembayaran
            if ($statusPembayaran && $statusPembayaran !== 'semua') {
                $validPaymentStatuses = [
                    Order::PAYMENT_STATUS_UNPAID,
                    Order::PAYMENT_STATUS_PAID
                ];

                if (in_array($statusPembayaran, $validPaymentStatuses)) {
                    $query->where('payment_status', $statusPembayaran);
                }
            }

            // Filter berdasarkan tanggal mulai
            if ($tanggalMulai) {
                $query->whereDate('created_at', '>=', $tanggalMulai);
            }

            // Filter berdasarkan tanggal akhir
            if ($tanggalAkhir) {
                $query->whereDate('created_at', '<=', $tanggalAkhir);
            }

            $orders = $query->latest('created_at')->paginate(15);

            return $this->ok(
                data: OrderResource::collection($orders)->response()->getData(),
                message: 'Laporan transaksi berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('ReportController::transactions - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil laporan transaksi'
            );
        }
    }
}
