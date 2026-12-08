<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table): void {
                $table->bigIncrements('MaYeuThich');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->unsignedBigInteger('MaSanPham');
                $table->boolean('ThongBaoHetHang')->default(true);
                $table->boolean('ThongBaoGiamGia')->default(true);
                $table->decimal('GiaMongMuon', 12, 2)->nullable();
                $table->timestamp('NgayTao')->nullable();
                $table->unique(['MaNguoiDung', 'MaSanPham'], 'wishlists_user_product_unique');
            });
        } else {
            if (! Schema::hasColumn('wishlists', 'MaYeuThich')) {
                Schema::table('wishlists', function (Blueprint $table): void {
                    $table->bigIncrements('MaYeuThich');
                });
            }
            if (! Schema::hasColumn('wishlists', 'ThongBaoHetHang')) {
                Schema::table('wishlists', function (Blueprint $table): void {
                    $table->boolean('ThongBaoHetHang')->default(true);
                });
            }
            if (! Schema::hasColumn('wishlists', 'ThongBaoGiamGia')) {
                Schema::table('wishlists', function (Blueprint $table): void {
                    $table->boolean('ThongBaoGiamGia')->default(true);
                });
            }
            if (! Schema::hasColumn('wishlists', 'GiaMongMuon')) {
                Schema::table('wishlists', function (Blueprint $table): void {
                    $table->decimal('GiaMongMuon', 12, 2)->nullable();
                });
            }
        }

        if (Schema::hasTable('users') && Schema::hasTable('products')
            && ! $this->foreignExists('wishlists', 'wishlists_user_fk')) {
            Schema::table('wishlists', function (Blueprint $table): void {
                $table->foreign('MaNguoiDung', 'wishlists_user_fk')
                    ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
                $table->foreign('MaSanPham', 'wishlists_product_fk')
                    ->references('MaSanPham')->on('products')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('wishlist_alerts')) {
            Schema::create('wishlist_alerts', function (Blueprint $table): void {
                $table->bigIncrements('MaThongBao');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->unsignedBigInteger('MaSanPham');
                $table->string('LoaiThongBao', 30);
                $table->string('NoiDung', 255);
                $table->timestamp('DaDocLuc')->nullable();
                $table->timestamp('NgayTao')->nullable();
                $table->index(['MaNguoiDung', 'DaDocLuc'], 'wishlist_alerts_user_read_index');
            });
        }

        if (Schema::hasTable('users') && Schema::hasTable('products')) {
            if (! $this->foreignExists('wishlist_alerts', 'wishlist_alerts_user_fk')) {
                Schema::table('wishlist_alerts', function (Blueprint $table): void {
                    $table->foreign('MaNguoiDung', 'wishlist_alerts_user_fk')
                        ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
                    $table->foreign('MaSanPham', 'wishlist_alerts_product_fk')
                        ->references('MaSanPham')->on('products')->cascadeOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_alerts');

        if (Schema::hasTable('wishlists')) {
            foreach (['GiaMongMuon', 'ThongBaoGiamGia', 'ThongBaoHetHang'] as $column) {
                if (Schema::hasColumn('wishlists', $column)) {
                    Schema::table('wishlists', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }

    private function foreignExists(string $table, string $constraint): bool
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return false;
        }

        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $constraint)
            ->exists();
    }
};
