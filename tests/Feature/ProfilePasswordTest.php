<?php

namespace Tests\Feature;

use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Tes halaman Profile dan ganti password untuk admin, dokter, dan pasien. Data di-rollback.
class ProfilePasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD_LAMA = 'secret123';
    private const PASSWORD_BARU = 'password-baru-123';

    private Poli $poli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poli = Poli::create(['nama_poli' => 'Poli Profile']);
    }

    public static function roles(): array
    {
        return [
            'admin' => ['admin'],
            'dokter' => ['dokter'],
            'pasien' => ['pasien'],
        ];
    }

    private function user(string $role): User
    {
        if ($role === 'pasien') {
            return User::buatPasien([
                'nama' => 'Pasien Profile', 'email' => uniqid('p') . '@test.local', 'password' => self::PASSWORD_LAMA,
            ]);
        }

        return User::create([
            'nama' => ucfirst($role) . uniqid(), 'email' => uniqid($role) . '@test.local',
            'password' => self::PASSWORD_LAMA, 'role' => $role,
            'id_poli' => $role === 'dokter' ? $this->poli->id : null,
        ]);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'current_password' => self::PASSWORD_LAMA,
            'password' => self::PASSWORD_BARU,
            'password_confirmation' => self::PASSWORD_BARU,
        ], $extra);
    }

    #[DataProvider('roles')]
    public function test_halaman_profile_menampilkan_akun_dan_menu_role_sendiri(string $role): void
    {
        $user = $this->user($role);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk();
        $response->assertSee($user->email);
        $response->assertSee('Menu ' . ucfirst($role));

        foreach (['admin', 'dokter', 'pasien'] as $lain) {
            if ($lain !== $role) {
                $response->assertDontSee('Menu ' . ucfirst($lain));
            }
        }
    }

    #[DataProvider('roles')]
    public function test_dashboard_role_memiliki_link_profile(string $role): void
    {
        $user = $this->user($role);

        $this->actingAs($user)->get("/{$role}/dashboard")
            ->assertOk()
            ->assertSee(route('profile.edit'));
    }

    #[DataProvider('roles')]
    public function test_role_dapat_mengganti_password_sendiri(string $role): void
    {
        $user = $this->user($role);
        $hashLama = $user->password;

        $this->actingAs($user)->put('/profile/password', $this->payload())
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertNotSame(self::PASSWORD_BARU, $fresh->password);
        $this->assertTrue(Hash::check(self::PASSWORD_BARU, $fresh->password));
        $this->assertFalse(Hash::check(self::PASSWORD_LAMA, $fresh->password));
        $this->assertNotSame($hashLama, $fresh->password);

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD_BARU])
            ->assertRedirect("/{$role}/dashboard");
    }

    #[DataProvider('roles')]
    public function test_password_lama_salah_ditolak(string $role): void
    {
        $user = $this->user($role);
        $hashLama = $user->password;

        $this->actingAs($user)->put('/profile/password', $this->payload(['current_password' => 'salah-total']))
            ->assertSessionHasErrors(['current_password' => 'Password lama salah.']);

        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_konfirmasi_password_tidak_cocok_ditolak(): void
    {
        $user = $this->user('pasien');
        $hashLama = $user->password;

        $this->actingAs($user)->put('/profile/password', $this->payload(['password_confirmation' => 'beda-sekali-123']))
            ->assertSessionHasErrors(['password' => 'Konfirmasi password tidak cocok.']);

        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_password_baru_kurang_dari_8_karakter_ditolak(): void
    {
        $user = $this->user('pasien');
        $hashLama = $user->password;

        $this->actingAs($user)->put('/profile/password', $this->payload([
            'password' => 'abc1234', 'password_confirmation' => 'abc1234',
        ]))->assertSessionHasErrors(['password' => 'Password baru minimal 8 karakter.']);

        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_password_baru_sama_dengan_password_lama_ditolak(): void
    {
        $user = $this->user('pasien');
        $hashLama = $user->password;

        $this->actingAs($user)->put('/profile/password', $this->payload([
            'password' => self::PASSWORD_LAMA, 'password_confirmation' => self::PASSWORD_LAMA,
        ]))->assertSessionHasErrors(['password' => 'Password baru harus berbeda dari password lama.']);

        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_payload_kosong_dan_tipe_salah_ditolak_tanpa_error_server(): void
    {
        $user = $this->user('dokter');
        $hashLama = $user->password;

        $this->actingAs($user)->put('/profile/password', [])
            ->assertSessionHasErrors(['current_password', 'password']);

        $this->actingAs($user)->put('/profile/password', $this->payload(['current_password' => ['x']]))
            ->assertSessionHasErrors(['current_password']);

        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_pengguna_tidak_dapat_mengubah_password_akun_lain(): void
    {
        $a = $this->user('pasien');
        $b = $this->user('admin');
        $hashB = $b->password;
        $hashA = $a->password;

        $this->actingAs($a)->put('/profile/password', $this->payload([
            'id' => $b->id, 'user_id' => $b->id, 'email' => $b->email, 'role' => 'admin',
        ]))->assertSessionHasNoErrors();

        $freshA = $a->fresh();
        $freshB = $b->fresh();

        $this->assertSame($hashB, $freshB->password);
        $this->assertTrue(Hash::check(self::PASSWORD_LAMA, $freshB->password));
        $this->assertNotSame($hashA, $freshA->password);
        $this->assertTrue(Hash::check(self::PASSWORD_BARU, $freshA->password));
        $this->assertSame('pasien', $freshA->role);
        $this->assertSame($a->email, $freshA->email);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
        $this->put('/profile/password', $this->payload())->assertRedirect(route('login'));
    }

    public function test_kegagalan_dan_keberhasilan_tampil_di_halaman_profile(): void
    {
        $user = $this->user('pasien');

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->put('/profile/password', $this->payload(['current_password' => 'salah-total']))
            ->assertSee('Password lama salah.')
            ->assertSee('Password gagal diubah.');

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->put('/profile/password', $this->payload())
            ->assertSee('Password berhasil diubah.');
    }
}
