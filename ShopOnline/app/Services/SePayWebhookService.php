<?php
// Đối chiếu thông báo SePay và cập nhật thanh toán đơn hàng.

namespace App\Services;

use App\Support\BankTransfer;
use App\Support\OrderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SePayWebhookService
{
    public function __construct(
        private readonly ?NotificationService $notificationService = null
    ) {
    }

    private function notifications(): NotificationService
    {
        return $this->notificationService ?? app(NotificationService::class);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function process(array $payload): string
    {
        $transactionId = (string) $payload['id'];
        $providerReference = 'SEPAY-'.$transactionId;
        $accountNumber = trim((string) ($payload['accountNumber'] ?? ''));
        $bankTransferConfig = config('storefront.bank_transfer', []);

        if (
            ($payload['transferType'] ?? null) !== 'in'
            || ! BankTransfer::isConfigured($bankTransferConfig)
            || $accountNumber !== trim((string) ($bankTransferConfig['account_number'] ?? ''))
        ) {
            return $this->ignore($transactionId, 'not_an_incoming_transfer_to_the_configured_account');
        }

        $orderNumber = $this->extractOrderNumber([
            (string) ($payload['content'] ?? ''),
            (string) ($payload['code'] ?? ''),
            (string) ($payload['description'] ?? ''),
        ]);

        if ($orderNumber === null) {
            return $this->ignore($transactionId, 'order_number_not_found');
        }

        $result = DB::transaction(function () use ($orderNumber, $providerReference, $payload): string {
            $order = DB::table('orders')
                ->where('SoDonHang', $orderNumber)
                ->lockForUpdate()
                ->first();

            if ($order === null || $order->TrangThai === OrderStatus::CANCELLED) {
                return 'ignored';
            }

            $existingTransaction = DB::table('payments')
                ->where('MaGiaoDichNhaCungCap', $providerReference)
                ->lockForUpdate()
                ->exists();

            if ($existingTransaction) {
                return 'duplicate';
            }

            $payment = DB::table('payments')
                ->where('MaDonHang', $order->MaDonHang)
                ->orderByDesc('MaThanhToan')
                ->lockForUpdate()
                ->first();

            if (
                $payment === null
                || $payment->PhuongThuc !== OrderStatus::PAYMENT_METHOD_BANK_TRANSFER
                || $payment->TrangThai !== OrderStatus::PAYMENT_STATUS_PENDING
            ) {
                return 'ignored';
            }

            if ((int) $payload['transferAmount'] !== (int) round((float) $payment->SoTien)) {
                return 'ignored';
            }

            $now = Carbon::now();

            DB::table('payments')
                ->where('MaThanhToan', $payment->MaThanhToan)
                ->update([
                    'TrangThai' => OrderStatus::PAYMENT_STATUS_PAID,
                    'MaGiaoDichNhaCungCap' => $providerReference,
                    'ThanhToanLuc' => $now,
                    'NgayCapNhat' => $now,
                ]);

            if (($order->MaNguoiDung ?? null) !== null) {
                $this->notifications()->notifyOrderStatus(
                    (int) $order->MaNguoiDung,
                    (int) $order->MaDonHang,
                    (string) $order->SoDonHang,
                    'Thanh toán đơn hàng ' . $order->SoDonHang,
                    sprintf('Đã nhận thanh toán chuyển khoản cho đơn hàng %s.', $order->SoDonHang),
                    $now
                );
            }

            return 'processed';
        });

        if ($result === 'processed') {
            Log::info('SePay confirmed a bank transfer payment.', [
                'transaction_id' => $transactionId,
                'order_number' => $orderNumber,
            ]);
        } elseif ($result === 'ignored') {
            $this->ignore($transactionId, 'order_or_payment_not_eligible');
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $texts
     */
    private function extractOrderNumber(array $texts): ?string
    {
        $matches = [];

        foreach ($texts as $text) {
            preg_match_all(
                '/(?<![A-Z0-9])DH-[0-9]{8}-[A-Z0-9]{6}(?![A-Z0-9])/i',
                $text,
                $textMatches
            );

            foreach ($textMatches[0] as $match) {
                $matches[strtoupper($match)] = true;
            }
        }

        return count($matches) === 1 ? (string) array_key_first($matches) : null;
    }

    private function ignore(string $transactionId, string $reason): string
    {
        Log::warning('SePay transaction was not applied to an order.', [
            'transaction_id' => $transactionId,
            'reason' => $reason,
        ]);

        return 'ignored';
    }
}
