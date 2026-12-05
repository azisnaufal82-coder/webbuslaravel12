<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_daftar_masuk_keluar(): void
    {
        $this->get(route('register'))->assertOk();
        $this->post(route('register'), ['name' => 'Cici', 'email' => 'c@x.com', 'phone' => '081234567890', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticated();
        $this->get(route('user.dashboard'))->assertOk()->assertSee('Cici');

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'c@x.com', 'password' => 'rahasia123'])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_password_lemah_ditolak(): void
    {
        $this->post(route('register'), ['name' => 'A', 'email' => 'a@x.com', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])->assertSessionHasErrors('password');
        $this->post(route('register'), ['name' => 'A', 'email' => 'a@x.com', 'password' => 'a1', 'password_confirmation' => 'a1'])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_login_salah_dan_dibatasi_setelah_5_kali(): void
    {
        User::factory()->create(['email' => 'b@x.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => 'b@x.com', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post(route('login'), ['email' => 'b@x.com', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_user_login_diarahkan_dari_halaman_login(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('user.dashboard'));
        $this->actingAs(User::factory()->admin()->create())->get(route('login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_profil_dan_ganti_password(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('user.profile'))->assertOk();
        $this->actingAs($u)->put(route('user.profile.update'), ['name' => 'Baru', 'email' => $u->email, 'phone' => '081299998888'])->assertSessionHas('success');
        $this->assertSame('Baru', $u->fresh()->name);

        $this->actingAs($u)->put(route('user.profile.password'), ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put(route('user.profile.password'), ['current_password' => 'password', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHas('success');
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $u->email, 'password' => 'baru12345'])->assertRedirect(route('user.dashboard'));
    }

    public function test_halaman_user_wajib_login(): void
    {
        foreach (['user.dashboard', 'user.bookings', 'user.profile'] as $r) {
            $this->get(route($r))->assertRedirect(route('login'));
        }
    }
}
