<?php

namespace Tests\Feature;

use App\Http\Requests\CheckoutRequest;
use App\Support\BankTransfer;
use App\Support\VietQr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class VietQrTest extends TestCase
{
    public function test_it_builds_a_vietqr_url_with_amount_note_and_account_name(): void
    {
        $url = VietQr::imageUrl([
            'bank_id' => '970412',
            'account_number' => '0123456789',
            'account_holder' => 'NGUYEN VAN DEMO',
        ], 1730000, 'CM DH-20261204-ABC123');

        $this->assertSame(
            'https://img.vietqr.io/image/970412-0123456789-compact2.png?amount=1730000&addInfo=CM%20DH-20261204-ABC123&accountName=NGUYEN%20VAN%20DEMO',
            $url
        );
    }

    public function test_it_does_not_build_a_vietqr_url_without_a_valid_bank_account(): void
    {
        $this->assertNull(VietQr::imageUrl([
            'bank_id' => '',
            'account_number' => '0123456789',
        ], 100000, 'CM DH-ORDER'));

        $this->assertNull(VietQr::imageUrl([
            'bank_id' => '970412',
            'account_number' => 'not-a-number',
        ], 100000, 'CM DH-ORDER'));
    }

    public function test_checkout_only_allows_bank_transfer_when_account_details_are_configured(): void
    {
        config(['storefront.bank_transfer' => []]);
        $rules = (new CheckoutRequest)->rules();
        $validator = Validator::make(
            ['PhuongThuc' => 'bank_transfer'],
            ['PhuongThuc' => $rules['PhuongThuc']]
        );

        $this->assertTrue($validator->fails());
        $this->assertFalse(BankTransfer::isConfigured([]));

        config(['storefront.bank_transfer' => [
            'bank_name' => 'Ngân hàng Demo',
            'account_number' => '1234567890',
            'account_holder' => 'NGUYEN VAN DEMO',
        ]]);
        $rules = (new CheckoutRequest)->rules();
        $validator = Validator::make(
            ['PhuongThuc' => 'bank_transfer'],
            ['PhuongThuc' => $rules['PhuongThuc']]
        );

        $this->assertFalse($validator->fails());
        $this->assertTrue(BankTransfer::isConfigured(config('storefront.bank_transfer')));
    }

    public function test_checkout_shows_shipping_fee_and_disables_unconfigured_bank_transfer(): void
    {
        $response = $this->view('checkout.index', [
            'user' => (object) ['HoTen' => 'Khách thử nghiệm', 'SoDienThoai' => '0900000000'],
            'summary' => [
                'items' => collect([
                    (object) [
                        'TenSanPham' => 'Sản phẩm thử nghiệm',
                        'SoLuong' => 1,
                        'DonGia' => 236000,
                        'ThanhTien' => 236000,
                    ],
                ]),
                'total_quantity' => 1,
                'subtotal' => 236000,
                'coupon' => null,
                'discount_amount' => 0,
                'shipping_fee_after_discount' => 30000,
                'total' => 266000,
            ],
            'addresses' => collect(),
            'defaultAddress' => null,
            'bankTransferConfig' => [],
            'bankTransferConfigured' => false,
            'errors' => new ViewErrorBag,
        ]);

        $response->assertSee('30.000 đ')
            ->assertSee('266.000 đ')
            ->assertSee('Cửa hàng chưa cấu hình tài khoản nhận chuyển khoản')
            ->assertDontSee('0000000000');
    }

    public function test_legacy_demo_bank_configuration_does_not_enable_a_fake_account(): void
    {
        $normalized = BankTransfer::normalize([
            'bank_name' => 'Ngân hàng Demo',
            'bank_id' => '',
            'account_number' => '0000000000',
            'account_holder' => 'CHU TAI KHOAN DEMO',
        ]);

        $this->assertSame(BankTransfer::DEFAULT_BANK_NAME, $normalized['bank_name']);
        $this->assertSame(BankTransfer::DEFAULT_BANK_ID, $normalized['bank_id']);
        $this->assertSame(BankTransfer::DEFAULT_ACCOUNT_NUMBER, $normalized['account_number']);
        $this->assertSame(BankTransfer::DEFAULT_ACCOUNT_HOLDER, $normalized['account_holder']);
        $this->assertFalse(BankTransfer::isConfigured($normalized));
    }
}
