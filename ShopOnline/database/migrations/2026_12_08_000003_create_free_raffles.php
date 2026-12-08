<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('raffle_campaigns')) {
            Schema::create('raffle_campaigns', function (Blueprint $table): void {
                $table->bigIncrements('MaRaffle');
                $table->string('TieuDe', 180);
                $table->string('DuongDan', 200)->unique();
                $table->text('MoTa')->nullable();
                $table->string('GiaiThuong', 200);
                $table->text('TheLe');
                $table->unsignedTinyInteger('SoNguoiThang')->default(1);
                $table->timestamp('BatDauLuc');
                $table->timestamp('KetThucLuc');
                $table->string('TrangThai', 20)->default('open');
                $table->char('SeedHash', 64);
                $table->text('SeedCipher');
                $table->text('SeedReveal')->nullable();
                $table->json('DanhSachVe')->nullable();
                $table->json('VeTrungThuong')->nullable();
                $table->unsignedBigInteger('MaNguoiTao')->nullable();
                $table->timestamp('RutThamLuc')->nullable();
                $table->timestamp('NgayTao')->nullable();
                $table->timestamp('NgayCapNhat')->nullable();
                $table->index(['TrangThai', 'KetThucLuc'], 'raffle_campaigns_status_end_index');
                $table->foreign('MaNguoiTao', 'raffle_campaigns_creator_fk')
                    ->references('MaNguoiDung')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('raffle_entries')) {
            Schema::create('raffle_entries', function (Blueprint $table): void {
                $table->bigIncrements('MaThamGia');
                $table->unsignedBigInteger('MaRaffle');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->char('MaVe', 12)->unique();
                $table->timestamp('NgayTao')->nullable();
                $table->unique(['MaRaffle', 'MaNguoiDung'], 'raffle_entries_campaign_user_unique');
                $table->index(['MaRaffle', 'MaVe'], 'raffle_entries_campaign_ticket_index');
                $table->foreign('MaRaffle', 'raffle_entries_campaign_fk')
                    ->references('MaRaffle')->on('raffle_campaigns')->cascadeOnDelete();
                $table->foreign('MaNguoiDung', 'raffle_entries_user_fk')
                    ->references('MaNguoiDung')->on('users')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('role_permissions')) {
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
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions') && Schema::hasTable('role_permissions')) {
            $permissionId = DB::table('permissions')->where('TenQuyen', 'raffles.manage')->value('MaQuyen');
            if ($permissionId !== null) {
                DB::table('role_permissions')->where('MaQuyen', $permissionId)->delete();
                DB::table('permissions')->where('MaQuyen', $permissionId)->delete();
            }
        }

        Schema::dropIfExists('raffle_entries');
        Schema::dropIfExists('raffle_campaigns');
    }
};
