<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SerialTest extends TestCase
{
    /** Contoh respons /search/shows TVmaze (dipersingkat). */
    private function hasilPencarianOffice(): array
    {
        return [
            [
                'score' => 0.9,
                'show' => [
                    'id' => 526,
                    'name' => 'The Office',
                    'language' => 'English',
                    'genres' => ['Comedy'],
                    'rating' => ['average' => 8.6],
                    'image' => ['medium' => 'https://static.tvmaze.com/office-medium.jpg'],
                ],
            ],
            [
                'score' => 0.7,
                'show' => [
                    'id' => 999,
                    'name' => 'Office Crime Story',
                    'language' => 'Japanese',
                    'genres' => ['Drama', 'Crime'],
                    'rating' => ['average' => null],
                    'image' => null,
                ],
            ],
        ];
    }

    /** Contoh respons /shows/526 TVmaze (dipersingkat). */
    private function detailOffice(): array
    {
        return [
            'id' => 526,
            'url' => 'https://www.tvmaze.com/shows/526/the-office',
            'name' => 'The Office',
            'language' => 'English',
            'genres' => ['Comedy'],
            'status' => 'Ended',
            'rating' => ['average' => 8.6],
            'image' => ['medium' => 'https://static.tvmaze.com/office-medium.jpg', 'original' => 'https://static.tvmaze.com/office.jpg'],
            'summary' => '<p>A mockumentary on a group of <b>typical office workers</b>.</p>',
        ];
    }

    // 1) Halaman awal tanpa parameter q
    public function test_halaman_awal_tanpa_q_menampilkan_form_dan_info(): void
    {
        Http::fake();

        $this->get('/')
            ->assertOk()
            ->assertViewIs('serial.index')
            ->assertSee('name="q"', false)
            ->assertSee('Semua Genre')
            ->assertSee('Masukkan judul serial untuk mulai mencari.')
            ->assertSee('https://www.tvmaze.com/', false)
            ->assertSee('https://creativecommons.org/licenses/by-sa/4.0/', false);

        Http::assertNothingSent();
    }

    // 2a) Pencarian normal
    public function test_pencarian_normal_menampilkan_kartu_serial(): void
    {
        Http::fake(['api.tvmaze.com/search/shows*' => Http::response($this->hasilPencarianOffice())]);

        $this->get('/?q=office')
            ->assertOk()
            ->assertSee('The Office')
            ->assertSee('Office Crime Story')
            ->assertSee('Comedy')
            ->assertSee('English')
            ->assertSee('8.6')
            ->assertSee('Rating: -')
            ->assertSee('images/no-poster.svg')
            ->assertSee('Lihat detail')
            ->assertSee(route('serial.show', 526), false)
            ->assertSee('col-12 col-md-6 col-lg-4');

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://api.tvmaze.com/search/shows')
            && $r['q'] === 'office'
            && $r->hasHeader('Accept', 'application/json'));
    }

    // 2b) Filter genre (fitur tantangan)
    public function test_filter_genre_menyaring_hasil(): void
    {
        Http::fake(['api.tvmaze.com/search/shows*' => Http::response($this->hasilPencarianOffice())]);

        $this->get('/?q=office&genre=Crime')
            ->assertOk()
            ->assertSee('Office Crime Story')
            ->assertDontSee('The Office');

        $this->get('/?q=office&genre=Romance')
            ->assertOk()
            ->assertSee('Serial tidak ditemukan. Coba kata lain.');
    }

    // 2c) Cache 5 menit: kata kunci sama tidak memanggil API dua kali
    public function test_pencarian_yang_sama_memakai_cache(): void
    {
        Http::fake(['api.tvmaze.com/search/shows*' => Http::response($this->hasilPencarianOffice())]);

        $this->get('/?q=office')->assertOk();
        $this->get('/?q=Office&genre=Comedy')->assertOk()->assertSee('The Office');

        Http::assertSentCount(1);
    }

    // 3) Validasi kata kunci terlalu pendek
    public function test_validasi_kata_kunci_terlalu_pendek(): void
    {
        Http::fake();

        $this->from('/')->get('/?q=a')
            ->assertRedirect('/')
            ->assertSessionHasErrors(['q' => 'Kata kunci minimal 2 karakter.']);

        $this->followingRedirects()->from('/')->get('/?q=a')
            ->assertOk()
            ->assertSee('Kata kunci minimal 2 karakter.');

        Http::assertNothingSent();
    }

    // 4) Pencarian tanpa kecocokan
    public function test_pencarian_tanpa_hasil_menampilkan_pesan_kosong(): void
    {
        Http::fake(['api.tvmaze.com/search/shows*' => Http::response([])]);

        $this->get('/?q=zzzzqqq')
            ->assertOk()
            ->assertSee('Serial tidak ditemukan. Coba kata lain.');
    }

    // 5) Halaman detail valid
    public function test_halaman_detail_valid(): void
    {
        Http::fake(['api.tvmaze.com/shows/526' => Http::response($this->detailOffice())]);

        $this->get('/serial/526')
            ->assertOk()
            ->assertViewIs('serial.show')
            ->assertSee('The Office')
            ->assertSee('Bahasa')
            ->assertSee('English')
            ->assertSee('Comedy')
            ->assertSee('Ended')
            ->assertSee('8.6')
            ->assertSee('A mockumentary on a group of typical office workers.')
            ->assertDontSee('<b>typical', false)
            ->assertSee('https://www.tvmaze.com/shows/526/the-office', false)
            ->assertSee('Kembali ke pencarian');
    }

    public function test_detail_poster_null_memakai_placeholder(): void
    {
        $data = $this->detailOffice();
        $data['image'] = null;
        Http::fake(['api.tvmaze.com/shows/526' => Http::response($data)]);

        $this->get('/serial/526')->assertOk()->assertSee('images/no-poster.svg');
    }

    // 6a) ID tidak ditemukan di TVmaze
    public function test_detail_id_tidak_ditemukan_404(): void
    {
        Http::fake(['api.tvmaze.com/shows/0' => Http::response(['name' => 'Not Found', 'status' => 404], 404)]);

        $this->get('/serial/0')
            ->assertNotFound()
            ->assertSee('Serial tidak ditemukan.');
    }

    // 6b) ID bukan angka ditolak route (whereNumber), API tidak dipanggil
    public function test_detail_id_bukan_angka_404(): void
    {
        Http::fake();

        $this->get('/serial/abc')->assertNotFound();

        Http::assertNothingSent();
    }

    // 7a) Respons 429 pada pencarian dan detail
    public function test_respons_429_menampilkan_pesan_batas_akses(): void
    {
        Http::fake([
            'api.tvmaze.com/search/shows*' => Http::response([], 429),
            'api.tvmaze.com/shows/*' => Http::response([], 429),
        ]);

        $this->get('/?q=office')
            ->assertOk()
            ->assertSee('Batas akses API tercapai. Coba sebentar lagi.');

        $this->get('/serial/526')
            ->assertOk()
            ->assertSee('Batas akses API tercapai. Coba sebentar lagi.');
    }

    // 7b) Kegagalan koneksi (ConnectionException)
    public function test_kegagalan_koneksi_menampilkan_pesan(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timeout'));

        $this->get('/?q=office')
            ->assertOk()
            ->assertSee('Koneksi ke API gagal. Periksa internet Anda.');

        $this->get('/serial/526')
            ->assertOk()
            ->assertSee('Koneksi ke API gagal. Periksa internet Anda.');
    }

    // Tambahan: error server umum dan format data tidak sesuai, serta error tidak ikut ter-cache
    public function test_error_umum_dan_format_tidak_sesuai(): void
    {
        Http::fakeSequence('api.tvmaze.com/search/shows*')
            ->push('server error', 500)
            ->push($this->hasilPencarianOffice());

        $this->get('/?q=office')->assertOk()->assertSee('Gagal mengambil data dari TVmaze. Coba lagi nanti.');
        // Percobaan berikutnya memanggil API lagi (error tidak di-cache) dan berhasil.
        $this->get('/?q=office')->assertOk()->assertSee('The Office');

        Http::fake(['api.tvmaze.com/shows/77' => Http::response('bukan json', 200)]);
        $this->get('/serial/77')->assertOk()->assertSee('Format data dari API tidak sesuai.');
    }
}
