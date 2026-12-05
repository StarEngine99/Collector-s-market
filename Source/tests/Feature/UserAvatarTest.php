<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserAvatarTest extends TestCase
{
    private string $png;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('user_avatars');
        Schema::create('user_avatars', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaNguoiDung')->primary();
            $table->binary('DuLieuAnh');
            $table->string('LoaiNoiDung', 100);
            $table->timestamp('NgayCapNhat')->nullable();
        });

        $this->png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
    }

    public function test_customer_avatar_is_saved_and_served_as_an_image(): void
    {
        $user = new User(['HoTen' => 'Khách hàng']);
        $user->setAttribute('MaNguoiDung', 42);
        $file = UploadedFile::fake()->createWithContent('avatar.png', $this->png);

        $this->actingAs($user)
            ->postJson(route('account.avatar.update'), ['avatar' => $file])
            ->assertOk()
            ->assertJsonPath('url', route('user-avatars.show', 42));

        $this->assertSame($this->png, DB::table('user_avatars')->where('MaNguoiDung', 42)->value('DuLieuAnh'));

        $response = $this->get(route('user-avatars.show', 42));
        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($this->png, $response->getContent());
    }
}
