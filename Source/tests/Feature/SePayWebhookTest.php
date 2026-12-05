<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SePayWebhookTest extends TestCase
{
    private const API_KEY = 'test-sepay-webhook-key';

    private const ACCOUNT_NUMBER = '1234567890';

    private const ORDER_NUMBER = 'DH-20261204-ABC123';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('payments');
        Schema::dropIfExists('orders');
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
            $table->string('SoDonHang')->unique();
            $table->string('TrangThai');
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('MaThanhToan');
            $table->unsignedBigInteger('MaDonHang');
            $table->string('PhuongThuc');
            $table->string('TrangThai');
            $table->string('MaGiaoDichNhaCungCap')->nullable()->unique();
            $table->decimal('SoTien', 12, 2);
            $table->timestamp('ThanhToanLuc')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });

        config([
            'sepay.webhook_api_key' => self::API_KEY,
            'storefront.bank_transfer' => [
                'bank_name' => 'Bank',
                'account_number' => self::ACCOUNT_NUMBER,
                'account_holder' => 'Store',
            ],
        ]);
    }

    public function test_it_marks_the_matching_pending_order_paid_and_handles_retries_idempotently(): void
    {
        $orderId = $this->createOrder();
        $this->createPayment($orderId, 230000);
        $payload = $this->incomingPayload(230000);

        $this->postJson(route('webhooks.sepay'), $payload, [
            'Authorization' => 'Apikey '.self::API_KEY,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('result', 'processed');

        $payment = DB::table('payments')->where('MaDonHang', $orderId)->first();
        $this->assertSame('paid', $payment->TrangThai);
        $this->assertSame('SEPAY-92704', $payment->MaGiaoDichNhaCungCap);
        $this->assertNotNull($payment->ThanhToanLuc);

        $this->postJson(route('webhooks.sepay'), $payload, [
            'Authorization' => 'Apikey '.self::API_KEY,
        ])->assertOk()
            ->assertJsonPath('result', 'duplicate');

        $this->assertSame(1, DB::table('payments')->where('TrangThai', 'paid')->count());
    }

    public function test_it_does_not_mark_an_order_paid_when_amount_or_account_does_not_match(): void
    {
        $orderId = $this->createOrder();
        $this->createPayment($orderId, 230000);

        $this->postJson(route('webhooks.sepay'), $this->incomingPayload(200000), [
            'Authorization' => 'Apikey '.self::API_KEY,
        ])->assertOk()->assertJsonPath('result', 'ignored');

        $wrongAccount = $this->incomingPayload(230000);
        $wrongAccount['accountNumber'] = '9999999999';
        $this->postJson(route('webhooks.sepay'), $wrongAccount, [
            'Authorization' => 'Apikey '.self::API_KEY,
        ])->assertOk()->assertJsonPath('result', 'ignored');

        $this->assertSame('pending', DB::table('payments')->where('MaDonHang', $orderId)->value('TrangThai'));
    }

    public function test_it_rejects_missing_or_invalid_api_keys(): void
    {
        $this->postJson(route('webhooks.sepay'), $this->incomingPayload(230000))
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->postJson(route('webhooks.sepay'), $this->incomingPayload(230000), [
            'Authorization' => 'Apikey wrong-key',
        ])->assertUnauthorized();
    }

    public function test_it_does_not_confirm_cancelled_orders(): void
    {
        $orderId = $this->createOrder('cancelled');
        $this->createPayment($orderId, 230000);

        $this->postJson(route('webhooks.sepay'), $this->incomingPayload(230000), [
            'Authorization' => 'Apikey '.self::API_KEY,
        ])->assertOk()->assertJsonPath('result', 'ignored');

        $this->assertSame('pending', DB::table('payments')->where('MaDonHang', $orderId)->value('TrangThai'));
    }

    private function createOrder(string $status = 'preparing'): int
    {
        return (int) DB::table('orders')->insertGetId([
            'SoDonHang' => self::ORDER_NUMBER,
            'TrangThai' => $status,
        ]);
    }

    private function createPayment(int $orderId, int $amount, string $method = 'bank_transfer'): void
    {
        DB::table('payments')->insert([
            'MaDonHang' => $orderId,
            'PhuongThuc' => $method,
            'TrangThai' => 'pending',
            'SoTien' => $amount,
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function incomingPayload(int $amount): array
    {
        return [
            'id' => 92704,
            'accountNumber' => self::ACCOUNT_NUMBER,
            'transferType' => 'in',
            'transferAmount' => $amount,
            'content' => 'CM '.self::ORDER_NUMBER,
        ];
    }
}
