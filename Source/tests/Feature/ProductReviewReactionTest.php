<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductReviewReactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('product_review_votes');
        Schema::dropIfExists('product_reviews');
        Schema::dropIfExists('products');

        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('MaSanPham');
            $table->string('DuongDan');
        });
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->bigIncrements('MaDanhGia');
            $table->unsignedBigInteger('MaSanPham');
            $table->string('TrangThai');
        });
        Schema::create('product_review_votes', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaDanhGia');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->string('Loai');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
            $table->unique(['MaDanhGia', 'MaNguoiDung']);
        });
    }

    public function test_customer_can_switch_or_remove_their_single_review_reaction(): void
    {
        $productId = (int) DB::table('products')->insertGetId(['DuongDan' => 'sample-product']);
        $reviewId = (int) DB::table('product_reviews')->insertGetId([
            'MaSanPham' => $productId,
            'TrangThai' => 'published',
        ]);
        $user = new User(['HoTen' => 'Khách hàng']);
        $user->setAttribute('MaNguoiDung', 42);
        $this->actingAs($user);
        $url = route('products.reviews.reaction', ['id' => $productId, 'reviewId' => $reviewId]);

        $this->post($url, ['reaction' => 'like'])
            ->assertRedirect(route('products.show', 'sample-product').'#review-'.$reviewId);
        $this->assertDatabaseHas('product_review_votes', [
            'MaDanhGia' => $reviewId,
            'MaNguoiDung' => 42,
            'Loai' => 'like',
        ]);

        $this->post($url, ['reaction' => 'dislike']);
        $this->assertDatabaseHas('product_review_votes', [
            'MaDanhGia' => $reviewId,
            'MaNguoiDung' => 42,
            'Loai' => 'dislike',
        ]);

        $this->post($url, ['reaction' => 'dislike']);
        $this->assertDatabaseMissing('product_review_votes', [
            'MaDanhGia' => $reviewId,
            'MaNguoiDung' => 42,
        ]);
    }
}
