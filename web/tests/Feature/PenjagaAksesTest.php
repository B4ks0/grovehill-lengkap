<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\RefreshTestDatabase;
use Tests\TestCase;

/**
 * Izin akses di aplikasi ini ditulis baris per baris di dalam rute
 * (abort_unless(grovehill_is_staff(), 403)), jadi satu baris yang lupa
 * ditulis membuat halaman staf terbuka untuk umum tanpa ada yang tahu.
 * Uji ini yang memberi tahu.
 */
class PenjagaAksesTest extends TestCase
{
    use RefreshTestDatabase;

    private function murid(): User
    {
        return User::query()->create([
            'name'     => 'Murid Uji',
            'email'    => 'murid.uji@grovehill.test',
            'password' => Hash::make('rahasia-uji'),
            'role'     => 'student',
        ]);
    }

    public function test_tamu_tidak_bisa_masuk_area_murid(): void
    {
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_tamu_tidak_bisa_masuk_area_staf(): void
    {
        foreach (['/admin'] as $url) {
            $balasan = $this->get($url);

            $this->assertContains(
                $balasan->getStatusCode(),
                [302, 403],
                "Halaman staf {$url} terbuka untuk tamu (status {$balasan->getStatusCode()})"
            );
        }
    }

    public function test_murid_biasa_ditolak_dari_area_staf(): void
    {
        $this->actingAs($this->murid());

        foreach (['/admin'] as $url) {
            $this->assertContains(
                $this->get($url)->getStatusCode(),
                [302, 403],
                "Murid biasa bisa membuka halaman staf {$url}"
            );
        }
    }
}
