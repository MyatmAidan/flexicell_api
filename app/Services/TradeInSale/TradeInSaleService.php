<?php

declare(strict_types=1);

namespace App\Services\TradeInSale;

use App\Events\OrderPlaced;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Installment;
use App\Models\InstallmentPayment;
use App\Models\InstallmentRate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTradeIn;
use App\Models\Payment;
use App\Models\Phone_model;
use App\Models\Product;
use App\Models\SecondPhonePurchase;
use App\Models\WarrantyDetail;
use App\Support\VariantStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TradeInSaleService implements TradeInSaleServiceInterface
{
    public function bootstrap(): array
    {
        return [
            'phone_models' => Phone_model::with('brand', 'category')->orderBy('model_name')->get(),
            'ram_options' => DB::table('ram_options')->orderBy('name')->get(['id', 'name', 'value']),
            'storage_options' => DB::table('storage_options')->orderBy('name')->get(['id', 'name', 'value']),
            'color_options' => DB::table('color_options')->orderBy('name')->get(['id', 'name', 'value']),
            'installment_rates' => InstallmentRate::orderBy('month_option')->get(['id', 'month_option', 'rate']),
        ];
    }

    public function searchCustomers(?string $query): array
    {
        return Customer::query()
            ->when($query, fn ($builder) => $builder
                ->where('name', 'like', '%'.$query.'%')
                ->orWhere('phone', 'like', '%'.$query.'%')
                ->orWhere('email', 'like', '%'.$query.'%'))
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'name', 'phone', 'email', 'address'])
            ->all();
    }

    public function checkout(array $validated, int|string $userId, Request $request): array
    {
        return DB::transaction(function () use ($validated, $userId, $request) {
            $tradeInImages = [];
            foreach (($validated['tradein_images'] ?? []) as $img) {
                if (is_string($img) && preg_match('/^data:image\/(\w+);base64,/', $img, $match)) {
                    $ext = $match[1] ?? 'jpg';
                    $data = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $img));
                    $filename = uniqid('ti_').'.'.$ext;
                    Storage::disk('public')->put('second_purchases/'.$filename, $data);
                    $tradeInImages[] = $filename;
                } elseif (is_string($img) && ! empty($img)) {
                    $tradeInImages[] = $img;
                }
            }

            if ($request->hasFile('tradein_image_files')) {
                foreach ($request->file('tradein_image_files') as $file) {
                    $path = $file->store('second_purchases', 'public');
                    $tradeInImages[] = basename($path);
                }
            }

            $ramId = $validated['tradein_ram'] ? VariantStock::upsertOption('ram_options', $validated['tradein_ram']) : null;
            $storageId = $validated['tradein_storage'] ? VariantStock::upsertOption('storage_options', $validated['tradein_storage']) : null;
            $colorId = $validated['tradein_color'] ? VariantStock::upsertOption('color_options', $validated['tradein_color']) : null;

            $purchase = SecondPhonePurchase::create([
                'user_id' => $userId,
                'phone_model_id' => $validated['tradein_phone_model_id'],
                'imei' => $validated['tradein_imei'],
                'ram_option_id' => $ramId,
                'storage_option_id' => $storageId,
                'color_option_id' => $colorId,
                'image' => $tradeInImages ?: null,
                'condition_grade' => $validated['tradein_condition'],
                'battery_percentage' => $validated['tradein_battery'],
                'buy_price' => $validated['tradein_buy_price'],
                'purchase_at' => $validated['tradein_purchase_at'] ?? now(),
            ]);

            $tradeInProduct = Product::firstOrCreate(
                ['phone_model_id' => $validated['tradein_phone_model_id'], 'product_type' => 'second hand'],
                ['description' => null]
            );

            $tradeInVariantId = VariantStock::findOrCreateVariantId(
                $tradeInProduct->id,
                $ramId,
                $storageId,
                $colorId
            );

            Device::create([
                'product_variant_id' => $tradeInVariantId,
                'second_purchase_id' => $purchase->id,
                'imei' => $validated['tradein_imei'],
                'battery_percentage' => $validated['tradein_battery'],
                'condition_grade' => $validated['tradein_condition'],
                'status' => 'available',
                'purchase_price' => $validated['tradein_buy_price'],
                'selling_price' => 0,
                'image' => $tradeInImages ?: null,
            ]);

            $tradeInCredit = (float) $validated['tradein_buy_price'];
            $items = $validated['items'];
            $orderItemsToCreate = [];
            $devicesToMark = [];
            $totalAmount = 0.0;
            $discountAmount = 0.0;

            foreach ($items as $index => $line) {
                $productId = (int) $line['product_id'];
                $quantity = (int) ($line['quantity'] ?? 1);
                $discountPrice = (float) ($line['discount_price'] ?? 0);
                $deviceId = $line['device_id'] ?? null;
                $imei = $line['imei'] ?? null;
                $isDeviceLine = ! empty($deviceId) || ! empty($imei);
                $ramOptionId = $line['ram_option_id'] ?? null;
                $storageOptionId = $line['storage_option_id'] ?? null;
                $colorOptionId = $line['color_option_id'] ?? null;
                $productVariantId = ! empty($line['product_variant_id']) ? (int) $line['product_variant_id'] : null;

                $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();

                if ($isDeviceLine) {
                    $device = $deviceId
                        ? Device::query()->with('productVariant')->lockForUpdate()->whereKey($deviceId)->first()
                        : Device::query()->with('productVariant')->lockForUpdate()->where('imei', $imei)->first();

                    if (! $device) {
                        throw ValidationException::withMessages(["items.$index.device_id" => ['Device not found.']]);
                    }
                    if ($device->status !== 'available' || ! is_null($device->order_id)) {
                        throw ValidationException::withMessages(["items.$index.device_id" => ['Device is not available.']]);
                    }
                    if (str_starts_with((string) $device->imei, 'PENDING-')) {
                        throw ValidationException::withMessages(["items.$index.device_id" => ['Device IMEI is not set yet.']]);
                    }

                    $unitPrice = $this->resolveLineUnitPrice($line, $device, $index);
                    $lineTotal = ($unitPrice - $discountPrice);
                    $totalAmount += $unitPrice;
                    $discountAmount += $discountPrice;

                    $orderItemsToCreate[] = [
                        'product_variant_id' => (int) $device->product_variant_id,
                        'quantity' => 1,
                        'device_id' => $device->id,
                        'unit_price' => $unitPrice,
                        'discount_price' => $discountPrice,
                        'total' => $lineTotal,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $devicesToMark[] = $device;
                } else {
                    if ($productVariantId) {
                        $pvRow = DB::table('product_variants')
                            ->where('id', $productVariantId)
                            ->where('product_id', $product->id)
                            ->first();
                        if (! $pvRow) {
                            throw ValidationException::withMessages(["items.$index.product_variant_id" => ['Variant does not belong to this product.']]);
                        }
                    }

                    $allocQuery = Device::query()
                        ->join('product_variants as pv', 'pv.id', '=', 'devices.product_variant_id')
                        ->where('pv.product_id', $product->id)
                        ->whereNull('devices.order_id')
                        ->where('devices.status', 'available')
                        ->select('devices.*')
                        ->lockForUpdate();

                    if ($productVariantId) {
                        $allocQuery->where('devices.product_variant_id', $productVariantId);
                    } else {
                        if ($ramOptionId) {
                            $allocQuery->where('pv.ram_option_id', $ramOptionId);
                        }
                        if ($storageOptionId) {
                            $allocQuery->where('pv.storage_option_id', $storageOptionId);
                        }
                        if ($colorOptionId) {
                            $allocQuery->where('pv.color_option_id', $colorOptionId);
                        }
                    }

                    $allocDevices = $allocQuery->limit($quantity)->get();
                    if ($allocDevices->count() < $quantity) {
                        throw ValidationException::withMessages(["items.$index.quantity" => ['Not enough available devices.']]);
                    }

                    foreach ($allocDevices as $allocDevice) {
                        $unitPrice = $this->resolveLineUnitPrice($line, $allocDevice, $index);
                        $lineTotal = ($unitPrice - $discountPrice);
                        $totalAmount += $unitPrice;
                        $discountAmount += $discountPrice;
                        $orderItemsToCreate[] = [
                            'product_variant_id' => (int) $allocDevice->product_variant_id,
                            'quantity' => 1,
                            'device_id' => $allocDevice->id,
                            'unit_price' => $unitPrice,
                            'discount_price' => $discountPrice,
                            'total' => $lineTotal,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $devicesToMark[] = $allocDevice;
                    }
                }
            }

            $customer = null;
            if (! empty($validated['customer_id'])) {
                $customer = Customer::find($validated['customer_id']);
            } elseif (! empty($validated['customer_name'])) {
                $customer = Customer::create([
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'] ?? null,
                    'nrc' => $validated['customer_nrc'] ?? null,
                    'address' => $validated['customer_address'] ?? null,
                ]);
            }

            $grandTotal = max(0, $totalAmount - $discountAmount - $tradeInCredit);
            $orderStatus = $validated['payment_type'] === 'installment' ? 'installment' : 'completed';

            $order = Order::create([
                'user_id' => $userId,
                'customer_id' => $customer?->id,
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => 0,
                'shipping_amount' => 0,
                'grand_total' => $grandTotal,
                'order_status' => $orderStatus,
                'shipping_address' => $validated['customer_address'] ?? null,
                'order_date' => now(),
                'status' => 'active',
            ]);

            foreach ($orderItemsToCreate as &$orderItem) {
                $orderItem['order_id'] = $order->id;
            }
            unset($orderItem);
            OrderItem::insert($orderItemsToCreate);

            foreach ($devicesToMark as $device) {
                $device->update(['order_id' => $order->id, 'status' => 'sold']);

                if ($customer && $device->warranty_id) {
                    $warranty = $device->warranty;
                    if ($warranty) {
                        WarrantyDetail::create([
                            'warranty_id' => $warranty->id,
                            'device_id' => $device->id,
                            'customer_id' => $customer->id,
                            'start_date' => now()->toDateString(),
                            'end_date' => now()->addMonths($warranty->warranty_month)->toDateString(),
                            'status' => 'active',
                        ]);
                    }
                }
            }

            OrderTradeIn::create([
                'order_id' => $order->id,
                'second_phone_purchase_id' => $purchase->id,
                'trade_in_credit' => $tradeInCredit,
            ]);

            if ($validated['payment_type'] === 'cash') {
                Payment::create([
                    'order_id' => $order->id,
                    'payment_type' => 'cash',
                    'amount' => $grandTotal,
                    'status' => 'completed',
                    'paid_at' => now(),
                ]);
            } elseif ($validated['payment_type'] === 'installment') {
                $rate = InstallmentRate::findOrFail($validated['installment_rate_id']);
                $months = (int) $rate->month_option;
                $ratePercent = (float) $rate->rate;
                $downPayment = (float) ($validated['down_payment'] ?? 0);
                $totalWithInt = $grandTotal * (1 + $ratePercent / 100);

                if ($downPayment < 0 || $downPayment > $totalWithInt) {
                    throw ValidationException::withMessages(['down_payment' => ['Down payment must be between 0 and total amount.']]);
                }

                $remaining = $totalWithInt - $downPayment;
                $monthly = $months > 0 ? ($remaining / $months) : $remaining;

                $installment = Installment::create([
                    'order_id' => $order->id,
                    'installment_rate_id' => $rate->id,
                    'total_amount' => $totalWithInt,
                    'down_payment' => $downPayment,
                    'remaining_amount' => $remaining,
                    'monthly_amount' => $monthly,
                    'months' => $months,
                    'start_date' => now()->toDateString(),
                ]);

                if ($downPayment > 0) {
                    InstallmentPayment::create([
                        'installment_id' => $installment->id,
                        'paid_amount' => $downPayment,
                        'status' => 'paid',
                        'paid_date' => now()->toDateString(),
                    ]);

                    Payment::create([
                        'order_id' => $order->id,
                        'payment_type' => 'installment_down',
                        'amount' => $downPayment,
                        'status' => 'completed',
                        'paid_at' => now(),
                    ]);
                }

                for ($i = 1; $i <= $months; $i++) {
                    InstallmentPayment::create([
                        'installment_id' => $installment->id,
                        'paid_amount' => round($monthly, 2),
                        'status' => 'pending',
                        'paid_date' => now()->addMonths($i)->toDateString(),
                    ]);
                }
            }

            event(new OrderPlaced($order->fresh(['customer'])));

            return [
                'order_id' => $order->id,
                'grand_total' => $order->grand_total,
                'receipt_url' => '/api/orders/'.$order->id.'/receipt',
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function resolveLineUnitPrice(array $line, Device $device, int $index): float
    {
        if (isset($line['unit_price']) && (float) $line['unit_price'] > 0) {
            return (float) $line['unit_price'];
        }

        $price = (float) ($device->selling_price ?? 0);
        if ($price <= 0) {
            throw ValidationException::withMessages([
                "items.$index.unit_price" => ['Device selling price is not set.'],
            ]);
        }

        return $price;
    }
}
