<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('product_reviews', 'PhanHoiCuaShop')) {
            Schema::table('product_reviews', function (Blueprint $table): void {
                $table->text('PhanHoiCuaShop')->nullable();
            });
        }

        if (! Schema::hasColumn('product_reviews', 'PhanHoiLuc')) {
            Schema::table('product_reviews', function (Blueprint $table): void {
                $table->timestamp('PhanHoiLuc')->nullable();
            });
        }

        if (! Schema::hasTable('product_review_votes')) {
            Schema::create('product_review_votes', function (Blueprint $table): void {
                $table->unsignedBigInteger('MaDanhGia');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->string('Loai', 10);
                $table->timestamp('NgayTao')->useCurrent();
                $table->timestamp('NgayCapNhat')->useCurrent();
                $table->unique(['MaDanhGia', 'MaNguoiDung'], 'product_review_votes_review_user_unique');
                $table->foreign('MaDanhGia', 'product_review_votes_review_fk')
                    ->references('MaDanhGia')
                    ->on('product_reviews')
                    ->cascadeOnDelete();
                $table->foreign('MaNguoiDung', 'product_review_votes_user_fk')
                    ->references('MaNguoiDung')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('user_avatars')) {
            Schema::create('user_avatars', function (Blueprint $table): void {
                $table->unsignedBigInteger('MaNguoiDung')->primary();
                $table->binary('DuLieuAnh');
                $table->string('LoaiNoiDung', 100);
                $table->timestamp('NgayCapNhat')->useCurrent();
                $table->foreign('MaNguoiDung', 'user_avatars_user_fk')
                    ->references('MaNguoiDung')
                    ->on('users')
                    ->cascadeOnDelete();
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE user_avatars MODIFY DuLieuAnh MEDIUMBLOB NOT NULL');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_avatars');
        Schema::dropIfExists('product_review_votes');

        if (Schema::hasColumn('product_reviews', 'PhanHoiLuc')) {
            Schema::table('product_reviews', function (Blueprint $table): void {
                $table->dropColumn('PhanHoiLuc');
            });
        }

        if (Schema::hasColumn('product_reviews', 'PhanHoiCuaShop')) {
            Schema::table('product_reviews', function (Blueprint $table): void {
                $table->dropColumn('PhanHoiCuaShop');
            });
        }
    }
};
