<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class MidtransService
{
    public function __construct(private OrderService $orderService) {}

    public function isConfigured(): bool
    {
        return filled($this->serverKey());
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function clientKey(): string
    {
        return (string) config('services.midtrans.client_key', '');
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Create or reuse a Midtrans Snap transaction for an unpaid order.
     *
     * @return array{snap_token: string, payment_url: string}
     */
    public function createSnapTransaction(Order $order): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi. Isi MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY di file .env.');
        }

        if ($order->status->isTerminal()) {
            throw new InvalidArgumentException('Pesanan yang sudah selesai, dibatalkan, atau kadaluarsa tidak dapat dibayar.');
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            throw new InvalidArgumentException('Pesanan ini sudah lunas.');
        }

        if (filled($order->snap_token) && filled($order->payment_url)) {
            return [
                'snap_token' => $order->snap_token,
                'payment_url' => $order->payment_url,
            ];
        }

        $order->loadMissing(['user', 'items.food', 'partner']);

        $itemDetails = $order->items->map(fn ($item): array => [
            'id' => (string) $item->food_id,
            'price' => (int) $item->unit_price,
            'quantity' => (int) $item->quantity,
            'name' => mb_substr($item->food?->name ?? 'Paket FoodRescue', 0, 50),
        ])->values()->all();

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->total,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => mb_substr($order->user?->name ?? 'Pembeli FoodRescue', 0, 50),
                'email' => $order->user?->email,
                'phone' => $order->user?->phone ?? '',
            ],
            'credit_card' => [
                'secure' => (bool) config('services.midtrans.is_3ds', true),
            ],
            'callbacks' => [
                'finish' => route('orders.index'),
            ],
        ];

        $response = $this->httpClient()->post($this->snapApiBaseUrl().'/transactions', $payload);

        if ($response->failed()) {
            $messages = $response->json('error_messages');
            $errorDetail = is_array($messages)
                ? implode('; ', $messages)
                : ($response->json('status_message') ?? 'Gagal membuat transaksi Midtrans.');

            throw new RuntimeException("Midtrans error ({$response->status()}): {$errorDetail}");
        }

        $token = (string) $response->json('token', '');
        $redirectUrl = (string) $response->json('redirect_url', '');

        if ($token === '' || $redirectUrl === '') {
            throw new RuntimeException('Midtrans tidak mengembalikan snap_token yang valid.');
        }

        $order->update([
            'snap_token' => $token,
            'payment_url' => $redirectUrl,
        ]);

        return [
            'snap_token' => $token,
            'payment_url' => $redirectUrl,
        ];
    }

    /**
     * Verify Midtrans webhook SHA-512 signature.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = $this->serverKey();
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');

        if ($serverKey === '' || $signatureKey === '' || $orderId === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Query Midtrans Status API directly to synchronize payment status
     * (useful in local sandbox where webhooks cannot reach localhost).
     */
    public function syncStatus(Order $order): Order
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi di file .env.');
        }

        $response = $this->httpClient()->get(
            $this->coreApiBaseUrl().'/'.urlencode($order->order_number).'/status'
        );

        if ($response->status() === 404) {
            return $order;
        }

        if ($response->failed()) {
            $detail = (string) ($response->json('status_message') ?? 'Gagal cek status Midtrans.');

            throw new RuntimeException("Midtrans status error ({$response->status()}): {$detail}");
        }

        return $this->applyStatusUpdate(
            order: $order,
            transactionStatus: (string) $response->json('transaction_status', 'pending'),
            fraudStatus: $response->json('fraud_status'),
            paymentType: $response->json('payment_type'),
        );
    }

    /**
     * Process an already-verified Midtrans webhook notification payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleNotification(array $payload): ?Order
    {
        $orderNumber = (string) ($payload['order_id'] ?? '');
        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            return null;
        }

        return $this->applyStatusUpdate(
            order: $order,
            transactionStatus: (string) ($payload['transaction_status'] ?? 'pending'),
            fraudStatus: isset($payload['fraud_status']) ? (string) $payload['fraud_status'] : null,
            paymentType: isset($payload['payment_type']) ? (string) $payload['payment_type'] : null,
        );
    }

    private function applyStatusUpdate(
        Order $order,
        string $transactionStatus,
        ?string $fraudStatus,
        ?string $paymentType,
    ): Order {
        $shouldCancelPendingOrder = false;

        $updated = DB::transaction(function () use (
            $order,
            $transactionStatus,
            $fraudStatus,
            $paymentType,
            &$shouldCancelPendingOrder,
        ): Order {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (filled($paymentType)) {
                $locked->payment_method = $paymentType;
            }

            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge')) {
                $locked->payment_status = PaymentStatus::Paid;
                $locked->paid_at = $locked->paid_at ?? now();

                if ($locked->status === OrderStatus::Pending) {
                    $locked->status = OrderStatus::Confirmed;
                }

                if (blank($locked->pickup_code)) {
                    $locked->pickup_code = $this->orderService->generatePickupCode();
                }
            } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
                if ($locked->payment_status !== PaymentStatus::Paid) {
                    $locked->payment_status = PaymentStatus::Failed;

                    if ($locked->status === OrderStatus::Pending) {
                        $shouldCancelPendingOrder = true;
                    }
                }
            } elseif (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                $locked->payment_status = PaymentStatus::Refunded;
            } elseif ($transactionStatus === 'pending') {
                if ($locked->payment_status !== PaymentStatus::Paid) {
                    $locked->payment_status = PaymentStatus::Pending;
                }
            }

            $locked->save();

            return $locked;
        });

        if ($shouldCancelPendingOrder) {
            $updated = $this->orderService->updateStatus($updated, OrderStatus::Cancelled);
        }

        return $updated->fresh(['partner', 'items.food', 'user']);
    }

    private function httpClient(): PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function serverKey(): string
    {
        return (string) config('services.midtrans.server_key', '');
    }

    private function snapApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';
    }

    private function coreApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }
}
