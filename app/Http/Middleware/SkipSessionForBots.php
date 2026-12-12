<?php

namespace App\Http\Middleware;

use App\Support\SocialProof;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bot, crawler, pratinjau link (WhatsApp, Googlebot, dsb) dan request tanpa user agent tidak perlu sesi
 * yang disimpan. Tanpa ini setiap kunjungan mereka menulis satu baris baru ke tabel `sessions`.
 *
 * Caranya: untuk request seperti itu, driver sesi dialihkan ke `array` (sesi hidup di memori selama
 * request saja, tidak menyentuh database). Halaman tetap tampil normal karena @csrf, old(), dan $errors tetap bekerja.
 *
 * Dipasang di AWAL grup `web` (sebelum StartSession) lewat bootstrap/app.php.
 *
 * Aman karena hanya berlaku bila SEMUA syarat ini terpenuhi:
 *  - metode GET/HEAD (bot tidak mengirim form),
 *  - belum punya cookie sesi (pengunjung yang sudah punya sesi tidak disentuh),
 *  - bukan halaman login, panel admin, atau halaman berisi form pribadi,
 *  - user agent terdeteksi bot oleh SocialProof::isBot().
 * Manusia yang salah terdeteksi sebagai bot tetap aman: cookie sesi tetap dikirim, sehingga
 * kunjungan berikutnya memakai sesi database biasa.
 */
class SkipSessionForBots
{
    /** Halaman yang selalu memakai sesi sungguhan. */
    private const ALWAYS_REAL_SESSION = [
        'login', 'login/*',
        'admin', 'admin/*',
        'super-admin', 'super-admin/*',
        'titip/*', 'ulasan/*', 'booking/*', 'invoice/*',
        'cek-garansi', 'cek-garansi/*',
        'csrf-token',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldSkip($request)) {
            config(['session.driver' => 'array']);
        }

        return $next($request);
    }

    private function shouldSkip(Request $request): bool
    {
        if (! config('store.sessions.bot_sessionless', true)) {
            return false;
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        if ($request->hasCookie((string) config('session.cookie'))) {
            return false;
        }

        if ($request->is(...self::ALWAYS_REAL_SESSION)) {
            return false;
        }

        return SocialProof::isBot($request->userAgent());
    }
}