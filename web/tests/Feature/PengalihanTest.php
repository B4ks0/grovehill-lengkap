<?php

namespace Tests\Feature;

use Tests\RefreshTestDatabase;
use Tests\TestCase;

/**
 * Alamat lama yang sudah tersebar di brosur dan hasil pencarian wajib tetap
 * hidup sebagai pengalihan permanen — bukan 404.
 */
class PengalihanTest extends TestCase
{
    use RefreshTestDatabase;

    private const PENGALIHAN = [
        '/konsultasi-gratis'    => '/daftar',
        '/register'             => '/daftar',
        '/en/konsultasi-gratis' => '/en/register',
        '/en/daftar'            => '/en/register',
    ];

    public function test_alamat_lama_dialihkan_permanen(): void
    {
        foreach (self::PENGALIHAN as $dari => $ke) {
            $balasan = $this->get($dari);
            $this->assertSame(301, $balasan->getStatusCode(), "Status {$dari}");
            $balasan->assertRedirect($ke);
        }
    }

    /** Rantai pengalihan itu racun buat SEO: tujuannya harus langsung 200. */
    public function test_tujuan_pengalihan_tidak_ikut_mengalihkan(): void
    {
        foreach (array_unique(array_values(self::PENGALIHAN)) as $tujuan) {
            $this->assertSame(200, $this->get($tujuan)->getStatusCode(), "Tujuan {$tujuan}");
        }
    }
}
