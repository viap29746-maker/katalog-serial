<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SerialController extends Controller
{
    /** Alamat dasar TVmaze API. */
    private const API = 'https://api.tvmaze.com';

    /** Lama cache hasil API (detik) = 5 menit. */
    private const CACHE_TTL = 300;

    /** Pilihan filter genre (nilai sesuai penulisan genre di TVmaze). */
    public const GENRES = ['Drama', 'Comedy', 'Action', 'Crime', 'Thriller', 'Science-Fiction', 'Romance'];

    private const PESAN_429 = 'Batas akses API tercapai. Coba sebentar lagi.';
    private const PESAN_KONEKSI = 'Koneksi ke API gagal. Periksa internet Anda.';
    private const PESAN_UMUM = 'Gagal mengambil data dari TVmaze. Coba lagi nanti.';
    private const PESAN_FORMAT = 'Format data dari API tidak sesuai.';

    /**
     * Halaman pencarian serial (GET /?q=...&genre=...).
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'min:2', 'max:60'],
            'genre' => ['nullable', 'string', 'max:30'],
        ], [
            'q.min' => 'Kata kunci minimal 2 karakter.',
            'q.max' => 'Kata kunci maksimal 60 karakter.',
            'q.string' => 'Kata kunci harus berupa teks.',
            'genre.max' => 'Genre maksimal 30 karakter.',
            'genre.string' => 'Genre harus berupa teks.',
        ]);

        $query = trim($validated['q'] ?? '');
        $genre = trim($validated['genre'] ?? '');
        $shows = [];
        $error = null;

        if ($query !== '') {
            try {
                // Cache 5 menit per kata kunci agar tidak request berulang ke TVmaze.
                $results = Cache::remember(
                    'tvmaze.search.'.md5(mb_strtolower($query)),
                    self::CACHE_TTL,
                    fn () => $this->ambilJson(self::API.'/search/shows', ['q' => $query])
                );

                // Ambil objek "show" dari tiap hasil, abaikan item yang formatnya rusak.
                $shows = array_values(array_filter(
                    array_map(fn ($item) => is_array($item) ? ($item['show'] ?? null) : null, $results),
                    'is_array'
                ));

                // Fitur tantangan: saring hasil berdasarkan genre yang dipilih.
                if ($genre !== '') {
                    $shows = array_values(array_filter($shows, function (array $show) use ($genre) {
                        $genres = array_map('mb_strtolower', (array) ($show['genres'] ?? []));

                        return in_array(mb_strtolower($genre), $genres, true);
                    }));
                }
            } catch (ConnectionException) {
                $error = self::PESAN_KONEKSI;
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        return view('serial.index', [
            'query' => $query,
            'genre' => $genre,
            'genres' => self::GENRES,
            'shows' => $shows,
            'error' => $error,
        ]);
    }

    /**
     * Halaman detail serial (GET /serial/{id}).
     */
    public function show(string $id)
    {
        $serial = null;
        $error = null;

        try {
            $serial = Cache::remember(
                'tvmaze.show.'.$id,
                self::CACHE_TTL,
                fn () => $this->ambilJson(self::API.'/shows/'.$id, [], true)
            );

            if (! isset($serial['id'], $serial['name'])) {
                throw new RuntimeException(self::PESAN_FORMAT);
            }
        } catch (HttpException $e) {
            // abort(404) juga turunan RuntimeException: teruskan agar tetap menjadi halaman 404.
            throw $e;
        } catch (ConnectionException) {
            $serial = null;
            $error = self::PESAN_KONEKSI;
        } catch (RuntimeException $e) {
            $serial = null;
            $error = $e->getMessage();
        }

        return view('serial.show', [
            'serial' => $serial,
            'error' => $error,
        ]);
    }

    /**
     * Memanggil TVmaze API dan mengembalikan JSON berupa array.
     * Melempar RuntimeException berisi pesan untuk pengguna jika gagal
     * (exception tidak disimpan oleh Cache::remember, jadi error tidak ikut ter-cache).
     *
     * @throws ConnectionException
     */
    private function ambilJson(string $url, array $params = [], bool $abortJika404 = false): array
    {
        $response = Http::acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->get($url, $params);

        if ($abortJika404 && $response->status() === 404) {
            abort(404, 'Serial tidak ditemukan.');
        }

        if ($response->status() === 429) {
            throw new RuntimeException(self::PESAN_429);
        }

        if ($response->failed()) {
            throw new RuntimeException(self::PESAN_UMUM);
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException(self::PESAN_FORMAT);
        }

        return $data;
    }
}
