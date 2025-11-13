<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Expense\StoreExpenseRequest;
use App\Http\Requests\Api\V1\Expense\UpdateExpenseRequest;
use App\Http\Resources\Api\V1\ExpenseResource;
use App\Models\Expense;
use App\Models\Outlet;
use App\Support\ResponseJson;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ExpenseController extends Controller
{
    use AuthorizesRequests, ResponseJson;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, Outlet $outlet): JsonResponse
    {
        try {
            $this->authorize('viewAny', [Expense::class, $outlet]);

            $kategori = $request->input('kategori');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            $query = Expense::where('outlet_id', $outlet->id)->with(['outlet']);

            if ($kategori) {
                $query->where('kategori', $kategori);
            }

            if ($startDate) {
                $query->whereDate('date', '>=', $startDate);
            }

            if ($endDate) {
                $query->whereDate('date', '<=', $endDate);
            }

            $expenses = $query->latest('date')->paginate(15);

            return $this->ok(
                data: ExpenseResource::collection($expenses)->response()->getData(),
                message: 'Daftar pengeluaran berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('ExpenseController::index - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil daftar pengeluaran'
            );
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExpenseRequest $request, Outlet $outlet): JsonResponse
    {
        try {
            $this->authorize('create', [Expense::class, $outlet]);

            $data = $request->validated();
            $data['outlet_id'] = $outlet->id;

            $expense = Expense::create($data);
            $expense->load(['outlet']);

            return $this->created(
                data: new ExpenseResource($expense),
                message: 'Pengeluaran berhasil dibuat'
            );
        } catch (Exception $e) {
            Log::error('ExpenseController::store - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal membuat pengeluaran'
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Outlet $outlet, Expense $expense): JsonResponse
    {
        try {
            $this->authorize('view', [$expense, $outlet]);

            if ($expense->outlet_id !== $outlet->id) {
                return $this->notFound(
                    message: 'Pengeluaran tidak ditemukan'
                );
            }

            $expense->load(['outlet']);

            return $this->ok(
                data: new ExpenseResource($expense),
                message: 'Detail pengeluaran berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('ExpenseController::show - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil detail pengeluaran'
            );
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExpenseRequest $request, Outlet $outlet, Expense $expense): JsonResponse
    {
        try {
            $this->authorize('update', [$expense, $outlet]);

            if ($expense->outlet_id !== $outlet->id) {
                return $this->notFound(
                    message: 'Pengeluaran tidak ditemukan'
                );
            }

            $data = $request->validated();
            $expense->update($data);
            $expense->load(['outlet']);

            return $this->ok(
                data: new ExpenseResource($expense),
                message: 'Pengeluaran berhasil diperbarui'
            );
        } catch (Exception $e) {
            Log::error('ExpenseController::update - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal memperbarui pengeluaran'
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Outlet $outlet, Expense $expense): JsonResponse
    {
        try {
            $this->authorize('delete', [$expense, $outlet]);

            if ($expense->outlet_id !== $outlet->id) {
                return $this->notFound(
                    message: 'Pengeluaran tidak ditemukan'
                );
            }

            $expense->delete();

            return $this->ok(
                data: null,
                message: 'Pengeluaran berhasil dihapus'
            );
        } catch (Exception $e) {
            Log::error('ExpenseController::destroy - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal menghapus pengeluaran'
            );
        }
    }
}
