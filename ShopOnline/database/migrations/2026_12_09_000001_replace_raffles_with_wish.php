<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->archiveLegacyRaffles();
        $this->removeRafflePermission();
        $this->createUserCouponsTable();
        $this->createWishTables();
        $this->seedSettings();
        $this->grantWishPermission();
    }

    public function down(): void
    {
        $this->removeWishPermission();

        foreach (['wish_claims', 'wish_history', 'wish_spin_grants', 'wish_pity', 'wish_items', 'wish_settings'] as $table) {
            Schema::dropIfExists($table);
        }

        if (Schema::hasTable('archived_raffle_entries') && ! Schema::hasTable('raffle_entries')) {
            Schema::rename('archived_raffle_entries', 'raffle_entries');
        }
        if (Schema::hasTable('archived_raffle_campaigns') && ! Schema::hasTable('raffle_campaigns')) {
            Schema::rename('archived_raffle_campaigns', 'raffle_campaigns');
        }
        $this->restoreRafflePermission();
    }

    private function archiveLegacyRaffles(): void
    {
        if (Schema::hasTable('raffle_entries') && ! Schema::hasTable('archived_raffle_entries')) {
            Schema::rename('raffle_entries', 'archived_raffle_entries');
        }
        if (Schema::hasTable('raffle_campaigns') && ! Schema::hasTable('archived_raffle_campaigns')) {
            Schema::rename('raffle_campaigns', 'archived_raffle_campaigns');
        }
    }

    private function removeRafflePermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('TenQuyen', 'raffles.manage')->value('MaQuyen');
        if ($permissionId !== null) {
            DB::table('role_permissions')->where('MaQuyen', $permissionId)->delete();
            DB::table('permissions')->where('MaQuyen', $permissionId)->delete();
        }
    }

    private function restoreRafflePermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        DB::table('permissions')->insertOrIgnore([
            'TenQuyen' => 'raffles.manage',
            'TenHienThi' => 'Quản lý raffle miễn phí',
        ]);
        $roleId = DB::table('roles')->where('TenVaiTro', 'administrator')->value('MaVaiTro');
        $permissionId = DB::table('permissions')->where('TenQuyen', 'raffles.manage')->value('MaQuyen');
        if ($roleId !== null && $permissionId !== null) {
            DB::table('role_permissions')->insertOrIgnore([
                'MaVaiTro' => $roleId,
                'MaQuyen' => $permissionId,
            ]);
        }
    }

    private function createUserCouponsTable(): void
    {
        if (Schema::hasTable('user_coupons')) {
            return;
        }

        Schema::create('user_coupons', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->timestamp('NgayLuu')->useCurrent();
            $table->primary(['MaNguoiDung', 'MaPhieuGiamGia']);
            $table->foreign('MaNguoiDung', 'user_coupons_manguoidung_foreign')
                ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
            $table->foreign('MaPhieuGiamGia', 'user_coupons_maphieugiamgia_foreign')
                ->references('MaPhieuGiamGia')->on('coupons')->cascadeOnDelete();
        });
    }

    private function createWishTables(): void
    {
        if (! Schema::hasTable('wish_settings')) {
            Schema::create('wish_settings', function (Blueprint $table): void {
                $table->string('TenCauHinh', 80)->primary();
                $table->string('GiaTri', 255);
                $table->timestamp('NgayCapNhat')->nullable();
            });
        }

        if (! Schema::hasTable('wish_items')) {
            Schema::create('wish_items', function (Blueprint $table): void {
                $table->bigIncrements('MaWishItem');
                $table->unsignedBigInteger('MaSanPham')->unique();
                $table->unsignedInteger('SoLuongTon')->nullable();
                $table->string('TrangThai', 20)->default('active');
                $table->timestamp('NgayTao')->nullable();
                $table->timestamp('NgayCapNhat')->nullable();
                $table->foreign('MaSanPham', 'wish_items_product_fk')
                    ->references('MaSanPham')->on('products')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('wish_pity')) {
            Schema::create('wish_pity', function (Blueprint $table): void {
                $table->unsignedBigInteger('MaNguoiDung')->primary();
                $table->unsignedInteger('SoLuotCoSan')->default(0);
                $table->unsignedSmallInteger('SoLuotChuaTrungDacBiet')->default(0);
                $table->timestamp('NgayTao')->nullable();
                $table->timestamp('NgayCapNhat')->nullable();
                $table->foreign('MaNguoiDung', 'wish_pity_user_fk')
                    ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('wish_spin_grants')) {
            Schema::create('wish_spin_grants', function (Blueprint $table): void {
                $table->bigIncrements('MaWishSpinGrant');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->string('LoaiNguon', 20);
                $table->string('MaNguon', 64);
                $table->unsignedInteger('SoLuotDuocCap');
                $table->unsignedInteger('SoLuotConLai');
                $table->unsignedInteger('SoLuotThuHoi')->default(0);
                $table->timestamp('NgayTao')->nullable();
                $table->unique(['MaNguoiDung', 'LoaiNguon', 'MaNguon'], 'wish_spin_grants_source_unique');
                $table->index(['MaNguoiDung', 'SoLuotConLai'], 'wish_spin_grants_balance_index');
                $table->foreign('MaNguoiDung', 'wish_spin_grants_user_fk')
                    ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('wish_history')) {
            Schema::create('wish_history', function (Blueprint $table): void {
                $table->bigIncrements('MaWishHistory');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->unsignedBigInteger('MaWishSpinGrant')->nullable();
                $table->unsignedBigInteger('MaWishItem')->nullable();
                $table->unsignedBigInteger('MaPhieuGiamGia')->nullable();
                $table->char('MaNhomQuay', 36);
                $table->unsignedTinyInteger('LuotTrongNhom');
                $table->string('HangThuong', 20);
                $table->string('TenPhanThuong', 200);
                $table->unsignedSmallInteger('SoThuTuPity');
                $table->timestamp('NgayQuay')->useCurrent();
                $table->unique(['MaNhomQuay', 'LuotTrongNhom'], 'wish_history_batch_spin_unique');
                $table->unique('MaPhieuGiamGia', 'wish_history_coupon_unique');
                $table->index(['MaNguoiDung', 'MaWishHistory'], 'wish_history_user_index');
                $table->foreign('MaNguoiDung', 'wish_history_user_fk')
                    ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
                $table->foreign('MaWishSpinGrant', 'wish_history_grant_fk')
                    ->references('MaWishSpinGrant')->on('wish_spin_grants')->nullOnDelete();
                $table->foreign('MaWishItem', 'wish_history_item_fk')
                    ->references('MaWishItem')->on('wish_items')->nullOnDelete();
                $table->foreign('MaPhieuGiamGia', 'wish_history_coupon_fk')
                    ->references('MaPhieuGiamGia')->on('coupons')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('wish_claims')) {
            Schema::create('wish_claims', function (Blueprint $table): void {
                $table->bigIncrements('MaWishClaim');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->unsignedBigInteger('MaWishHistory')->unique();
                $table->unsignedBigInteger('MaWishItem');
                $table->string('TrangThai', 20)->default('pending');
                $table->string('TenNguoiNhan', 150)->nullable();
                $table->string('SoDienThoai', 30)->nullable();
                $table->text('DiaChiGiaoHang')->nullable();
                $table->text('GhiChuAdmin')->nullable();
                $table->string('MaVanDon', 100)->nullable();
                $table->unsignedBigInteger('MaNguoiXuLy')->nullable();
                $table->timestamp('NgayTao')->nullable();
                $table->timestamp('NgayCapNhat')->nullable();
                $table->index(['TrangThai', 'NgayTao'], 'wish_claims_status_date_index');
                $table->foreign('MaNguoiDung', 'wish_claims_user_fk')
                    ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
                $table->foreign('MaWishHistory', 'wish_claims_history_fk')
                    ->references('MaWishHistory')->on('wish_history')->cascadeOnDelete();
                $table->foreign('MaWishItem', 'wish_claims_item_fk')
                    ->references('MaWishItem')->on('wish_items')->restrictOnDelete();
                $table->foreign('MaNguoiXuLy', 'wish_claims_admin_fk')
                    ->references('MaNguoiDung')->on('users')->nullOnDelete();
            });
        }
    }

    private function seedSettings(): void
    {
        DB::table('wish_settings')->insertOrIgnore([
            ['TenCauHinh' => 'points_per_spin', 'GiaTri' => '160'],
            ['TenCauHinh' => 'special_percent', 'GiaTri' => '1'],
            ['TenCauHinh' => 'rare_percent', 'GiaTri' => '15'],
            ['TenCauHinh' => 'pity_threshold', 'GiaTri' => '100'],
            ['TenCauHinh' => 'rare_expiry_days', 'GiaTri' => '30'],
            ['TenCauHinh' => 'daily_login_spins', 'GiaTri' => '1'],
            ['TenCauHinh' => 'completed_order_spins', 'GiaTri' => '1'],
        ]);
    }

    private function grantWishPermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        DB::table('permissions')->insertOrIgnore([
            'TenQuyen' => 'wishes.manage',
            'TenHienThi' => 'Quản lý Cầu Nguyện Gacha',
        ]);
        $roleId = DB::table('roles')->where('TenVaiTro', 'administrator')->value('MaVaiTro');
        $permissionId = DB::table('permissions')->where('TenQuyen', 'wishes.manage')->value('MaQuyen');
        if ($roleId !== null && $permissionId !== null) {
            DB::table('role_permissions')->insertOrIgnore([
                'MaVaiTro' => $roleId,
                'MaQuyen' => $permissionId,
            ]);
        }
    }

    private function removeWishPermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('TenQuyen', 'wishes.manage')->value('MaQuyen');
        if ($permissionId !== null) {
            DB::table('role_permissions')->where('MaQuyen', $permissionId)->delete();
            DB::table('permissions')->where('MaQuyen', $permissionId)->delete();
        }
    }
};
