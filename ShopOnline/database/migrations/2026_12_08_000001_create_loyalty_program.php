<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tiers')) {
            Schema::create('tiers', function (Blueprint $table): void {
                $table->bigIncrements('MaHang');
                $table->string('TenHang', 40)->unique();
                $table->decimal('MocChiTieu', 14, 2)->default(0);
                $table->decimal('PhanTramGiam', 5, 2)->default(0);
                $table->unsignedTinyInteger('ThuTu')->unique();
                $table->timestamp('NgayTao')->nullable();
                $table->timestamp('NgayCapNhat')->nullable();
            });
        }

        $now = now();
        DB::table('tiers')->insertOrIgnore([
            ['TenHang' => 'Đồng', 'MocChiTieu' => 0, 'PhanTramGiam' => 0, 'ThuTu' => 1, 'NgayTao' => $now, 'NgayCapNhat' => $now],
            ['TenHang' => 'Bạc', 'MocChiTieu' => 2000000, 'PhanTramGiam' => 3, 'ThuTu' => 2, 'NgayTao' => $now, 'NgayCapNhat' => $now],
            ['TenHang' => 'Vàng', 'MocChiTieu' => 5000000, 'PhanTramGiam' => 5, 'ThuTu' => 3, 'NgayTao' => $now, 'NgayCapNhat' => $now],
            ['TenHang' => 'Kim cương', 'MocChiTieu' => 10000000, 'PhanTramGiam' => 8, 'ThuTu' => 4, 'NgayTao' => $now, 'NgayCapNhat' => $now],
        ]);

        if (Schema::hasTable('users')) {
            $addTotalSpent = ! Schema::hasColumn('users', 'TongChiTieu');
            if (! Schema::hasColumn('users', 'DiemThuong')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->bigInteger('DiemThuong')->default(0);
                });
            }
            if ($addTotalSpent) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->decimal('TongChiTieu', 14, 2)->default(0);
                });
            }
            if (! Schema::hasColumn('users', 'MaHang')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->unsignedBigInteger('MaHang')->nullable()->index();
                });
            }

            if ($addTotalSpent && Schema::hasTable('orders')) {
                DB::table('users')->orderBy('MaNguoiDung')->chunkById(500, function ($users): void {
                    foreach ($users as $user) {
                        $spent = (float) DB::table('orders')
                            ->where('MaNguoiDung', $user->MaNguoiDung)
                            ->where('TrangThai', 'completed')
                            ->sum('TongTien');
                        DB::table('users')->where('MaNguoiDung', $user->MaNguoiDung)->update([
                            'TongChiTieu' => $spent,
                        ]);
                    }
                }, 'MaNguoiDung');
            }

            DB::table('users')->orderBy('MaNguoiDung')->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    $tierId = DB::table('tiers')
                        ->where('MocChiTieu', '<=', (float) $user->TongChiTieu)
                        ->orderByDesc('MocChiTieu')
                        ->value('MaHang');
                    if ($tierId !== null && (int) $user->MaHang !== (int) $tierId) {
                        DB::table('users')->where('MaNguoiDung', $user->MaNguoiDung)->update([
                            'MaHang' => $tierId,
                        ]);
                    }
                }
            }, 'MaNguoiDung');

            $bronzeId = DB::table('tiers')->where('TenHang', 'Đồng')->value('MaHang');
            if ($bronzeId !== null) {
                DB::table('users')->whereNull('MaHang')->update(['MaHang' => $bronzeId]);
            }

            if (! $this->hasForeignKey('users', 'users_tier_fk')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->foreign('MaHang', 'users_tier_fk')->references('MaHang')->on('tiers')->nullOnDelete();
                });
            }
        }

        if (Schema::hasTable('orders')) {
            if (! Schema::hasColumn('orders', 'LoyaltyDiscount')) {
                Schema::table('orders', function (Blueprint $table): void {
                    $table->decimal('LoyaltyDiscount', 12, 2)->default(0);
                });
            }
            if (! Schema::hasColumn('orders', 'points_given')) {
                Schema::table('orders', function (Blueprint $table): void {
                    $table->unsignedInteger('points_given')->nullable();
                });
            }
            if (! Schema::hasColumn('orders', 'points_redeemed')) {
                Schema::table('orders', function (Blueprint $table): void {
                    $table->unsignedInteger('points_redeemed')->default(0);
                });
            }
        }

        if (! Schema::hasTable('point_logs')) {
            Schema::create('point_logs', function (Blueprint $table): void {
                $table->bigIncrements('MaLog');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->unsignedBigInteger('MaDonHang')->nullable();
                $table->string('LoaiThayDoi', 40);
                $table->bigInteger('DiemThayDoi');
                $table->bigInteger('SoDuSauThayDoi');
                $table->string('GhiChu', 255)->nullable();
                $table->timestamp('NgayTao')->nullable();
                $table->index(['MaNguoiDung', 'MaLog'], 'point_logs_user_index');
                $table->foreign('MaNguoiDung', 'point_logs_user_fk')->references('MaNguoiDung')->on('users')->cascadeOnDelete();
                $table->foreign('MaDonHang', 'point_logs_order_fk')->references('MaDonHang')->on('orders')->nullOnDelete();
            });
        }

        $this->updateOrderStatusConstraint();
        $this->grantLoyaltyPermission();
    }

    public function down(): void
    {
        $this->removeLoyaltyPermission();

        if (Schema::hasTable('point_logs')) {
            Schema::drop('point_logs');
        }

        if (Schema::hasTable('orders')) {
            $this->dropColumnIfExists('orders', 'points_redeemed');
            $this->dropColumnIfExists('orders', 'points_given');
            $this->dropColumnIfExists('orders', 'LoyaltyDiscount');
        }

        if (Schema::hasTable('users')) {
            if ($this->hasForeignKey('users', 'users_tier_fk')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->dropForeign('users_tier_fk');
                });
            }
            $this->dropColumnIfExists('users', 'MaHang');
            $this->dropColumnIfExists('users', 'TongChiTieu');
            $this->dropColumnIfExists('users', 'DiemThuong');
        }

        if (Schema::hasTable('tiers')) {
            Schema::drop('tiers');
        }

        $this->updateOrderStatusConstraint(false);
    }

    private function updateOrderStatusConstraint(bool $includeReturned = true): void
    {
        if (! Schema::hasTable('orders') || ! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        try {
            DB::statement('ALTER TABLE orders DROP CHECK orders_status_check');
        } catch (\Throwable) {
            try {
                DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_status_check');
            } catch (\Throwable) {
                return;
            }
        }

        $statuses = [
            'preparing', 'prepared', 'shipping', 'in_transit', 'delivering',
            'completed', 'cancelled', 'pending', 'confirmed', 'processing', 'shipped',
        ];
        if ($includeReturned) {
            $statuses[] = 'returned';
        }
        $values = implode(', ', array_map(static fn (string $status): string => "'" . $status . "'", $statuses));

        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (TrangThai IN ({$values}))");
    }

    private function grantLoyaltyPermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        DB::table('permissions')->insertOrIgnore([
            'TenQuyen' => 'loyalty.manage',
            'TenHienThi' => 'Quản lý hạng thành viên và điểm thưởng',
        ]);

        $roleId = DB::table('roles')->where('TenVaiTro', 'administrator')->value('MaVaiTro');
        $permissionId = DB::table('permissions')->where('TenQuyen', 'loyalty.manage')->value('MaQuyen');
        if ($roleId !== null && $permissionId !== null) {
            DB::table('role_permissions')->insertOrIgnore([
                'MaVaiTro' => $roleId,
                'MaQuyen' => $permissionId,
            ]);
        }
    }

    private function removeLoyaltyPermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('TenQuyen', 'loyalty.manage')->value('MaQuyen');
        if ($permissionId !== null) {
            DB::table('role_permissions')->where('MaQuyen', $permissionId)->delete();
            DB::table('permissions')->where('MaQuyen', $permissionId)->delete();
        }
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return false;
        }

        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $name)
            ->exists();
    }

    private function dropColumnIfExists(string $tableName, string $columnName): void
    {
        if (Schema::hasColumn($tableName, $columnName)) {
            Schema::table($tableName, function (Blueprint $table) use ($columnName): void {
                $table->dropColumn($columnName);
            });
        }
    }
};
