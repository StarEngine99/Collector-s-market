<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicProductsApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('MaDanhMuc');
            $table->string('TenDanhMuc');
            $table->string('DuongDan');
            $table->string('TrangThai');
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('MaSanPham');
            $table->unsignedBigInteger('MaDanhMuc');
            $table->string('MaSKU');
            $table->string('TenSanPham');
            $table->string('DuongDan');
            $table->text('MoTa')->nullable();
            $table->decimal('Gia', 12, 2);
            $table->unsignedInteger('SoLuongTon');
            $table->string('TrangThai');
            $table->boolean('NoiBat');
            $table->timestamp('NgayDang')->nullable();
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->bigIncrements('MaHinhAnh');
            $table->unsignedBigInteger('MaSanPham');
            $table->string('DuongDanHinhAnh');
            $table->string('MoTaHinhAnh')->nullable();
            $table->unsignedInteger('ThuTuSapXep');
        });
        Schema::create('promotion_products', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaSanPham');
            $table->unsignedBigInteger('MaKhuyenMai');
        });
        Schema::create('promotions', function (Blueprint $table): void {
            $table->bigIncrements('MaKhuyenMai');
            $table->string('LoaiGiamGia');
            $table->decimal('GiaTriGiam', 12, 2);
            $table->string('TrangThai');
            $table->timestamp('BatDauLuc');
            $table->timestamp('KetThucLuc');
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
            $table->string('TrangThai');
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaDonHang');
            $table->unsignedBigInteger('MaSanPham')->nullable();
            $table->unsignedInteger('SoLuong');
        });
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->bigIncrements('MaDanhGia');
            $table->unsignedBigInteger('MaSanPham');
            $table->unsignedTinyInteger('SoSao');
            $table->string('TrangThai');
        });
    }

    public function test_api_returns_only_public_products_with_safe_fields_and_pagination(): void
    {
        $categoryId = $this->createCategory('active');
        $visibleIds = [
            $this->createProduct($categoryId, 'Figure Alpha', 'figure-alpha', 'active'),
            $this->createProduct($categoryId, 'Figure Beta', 'figure-beta', 'active'),
            $this->createProduct($categoryId, 'Figure Gamma', 'figure-gamma', 'active'),
        ];
        $hiddenId = $this->createProduct($categoryId, 'Hidden Figure', 'hidden-figure', 'hidden');
        $deletedId = $this->createProduct($categoryId, 'Deleted Figure', 'deleted-figure', 'active', true);
        $hiddenCategoryId = $this->createCategory('hidden');
        $hiddenCategoryProductId = $this->createProduct(
            $hiddenCategoryId,
            'Hidden Category Figure',
            'hidden-category-figure',
            'active'
        );

        $response = $this->getJson('/api/v1/products?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.name', 'Figure Gamma')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'name',
                    'slug',
                    'description',
                    'price',
                    'sale_price',
                    'on_sale',
                    'discount_percent',
                    'image_url',
                    'image_alt',
                    'product_url',
                    'category' => ['name', 'slug'],
                    'featured',
                    'published_at',
                ]],
            ])
            ->assertJsonMissingPath('data.0.stock')
            ->assertJsonMissingPath('data.0.sku');

        $this->assertSame(
            [$visibleIds[2], $visibleIds[1]],
            array_column($response->json('data'), 'id')
        );
        foreach ([$hiddenId, $deletedId, $hiddenCategoryProductId, $visibleIds[0]] as $id) {
            $this->assertNotContains($id, array_column($response->json('data'), 'id'));
        }

        $this->getJson('/api/v1/products?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visibleIds[0])
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_api_validates_pagination_and_supports_search(): void
    {
        $categoryId = $this->createCategory('active');
        $this->createProduct($categoryId, 'Collector Dragon', 'collector-dragon', 'active');
        $this->createProduct($categoryId, 'Collector Knight', 'collector-knight', 'active');

        $this->getJson('/api/v1/products?q=Dragon')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Collector Dragon');

        $this->getJson('/api/v1/products?per_page=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    private function createCategory(string $status): int
    {
        return (int) DB::table('categories')->insertGetId([
            'TenDanhMuc' => 'Category ' . uniqid(),
            'DuongDan' => 'category-' . uniqid(),
            'TrangThai' => $status,
        ]);
    }

    private function createProduct(
        int $categoryId,
        string $name,
        string $slug,
        string $status,
        bool $deleted = false
    ): int {
        return (int) DB::table('products')->insertGetId([
            'MaDanhMuc' => $categoryId,
            'MaSKU' => strtoupper($slug) . '-' . uniqid(),
            'TenSanPham' => $name,
            'DuongDan' => $slug,
            'MoTa' => 'Description for ' . $name,
            'Gia' => 100000,
            'SoLuongTon' => 5,
            'TrangThai' => $status,
            'NoiBat' => false,
            'NgayDang' => Carbon::now(),
            'NgayXoa' => $deleted ? Carbon::now() : null,
        ]);
    }
}
