<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->bigIncrements('MaThongBao');
                $table->unsignedBigInteger('MaNguoiDung')->nullable();
                $table->string('LoaiThongBao', 40);
                $table->string('TieuDe', 180);
                $table->string('NoiDung', 500);
                $table->string('DuongDanDich', 500)->nullable();
                $table->string('LoaiDoiTuong', 50)->nullable();
                $table->unsignedBigInteger('MaDoiTuong')->nullable();
                $table->timestamp('NgayTao')->nullable();

                $table->index(['MaNguoiDung', 'NgayTao'], 'notifications_user_date_index');
                $table->index(['LoaiThongBao', 'NgayTao'], 'notifications_type_date_index');
                $table->index(['LoaiDoiTuong', 'MaDoiTuong'], 'notifications_subject_index');
            });
        }

        if (Schema::hasTable('users') && ! $this->foreignExists('notifications', 'notifications_user_fk')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->foreign('MaNguoiDung', 'notifications_user_fk')
                    ->references('MaNguoiDung')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('notification_reads')) {
            Schema::create('notification_reads', function (Blueprint $table): void {
                $table->unsignedBigInteger('MaThongBao');
                $table->unsignedBigInteger('MaNguoiDung');
                $table->timestamp('DaDocLuc')->nullable();

                $table->primary(['MaThongBao', 'MaNguoiDung'], 'notification_reads_primary');
                $table->index(['MaNguoiDung', 'DaDocLuc'], 'notification_reads_user_read_index');
            });
        }

        if (Schema::hasTable('notifications')
            && Schema::hasTable('users')
            && ! $this->foreignExists('notification_reads', 'notification_reads_notification_fk')) {
            Schema::table('notification_reads', function (Blueprint $table): void {
                $table->foreign('MaThongBao', 'notification_reads_notification_fk')
                    ->references('MaThongBao')
                    ->on('notifications')
                    ->cascadeOnDelete();
                $table->foreign('MaNguoiDung', 'notification_reads_user_fk')
                    ->references('MaNguoiDung')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_reads');
        Schema::dropIfExists('notifications');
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
