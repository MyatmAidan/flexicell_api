<?php

declare(strict_types=1);

namespace App\Services\Installment;

use App\Models\Installment;
use App\Models\InstallmentPayment;
use App\Models\PaymentCustomer;
use App\Utility;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InstallmentService implements InstallmentServiceInterface
{
    private const LIST_RELATIONS = ['order.customer', 'rate', 'payments'];

    private const DETAIL_RELATIONS = [
        'order.items.product.phoneModel.brand',
        'order.items.device',
        'order.customer',
        'order.paymentCustomer',
        'rate',
        'payments',
    ];

    public function getAll(Request $request)
    {
        $query = Installment::with(self::LIST_RELATIONS);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('shipping_address', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $query = Utility::applyFilter($request, $query, ['order_id', 'installment_rate_id']);
        $query = Utility::applySearchDateBetween($request, $query, 'start_date');
        $query = Utility::applySort(
            $request,
            $query,
            ['id', 'order_id', 'total_amount', 'down_payment', 'monthly_amount', 'months', 'start_date', 'created_at'],
            'id'
        );
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Installment
    {
        $installment = Installment::with(self::DETAIL_RELATIONS)->find($id);

        if (! $installment) {
            return null;
        }

        $paymentCustomer = $installment->order?->paymentCustomer;
        if (! $paymentCustomer && $installment->order?->customer_id) {
            $paymentCustomer = PaymentCustomer::query()
                ->where('customer_id', $installment->order->customer_id)
                ->where('payment_method', 'installment')
                ->whereRaw('ABS(amount - ?) < 0.01', [$installment->order->grand_total])
                ->orderByDesc('id')
                ->first();
        }

        $installment->setRelation('resolvedPaymentCustomer', $paymentCustomer);

        return $installment;
    }

    public function markPaid(int|string $paymentId): InstallmentPayment
    {
        $payment = InstallmentPayment::with('installment')->findOrFail($paymentId);

        if ($payment->status === 'paid') {
            throw ValidationException::withMessages([
                'payment' => ['Already marked as paid.'],
            ]);
        }

        $payment->update([
            'status' => 'paid',
            'paid_date' => now()->toDateString(),
        ]);

        return $payment->fresh(['installment']);
    }
}
