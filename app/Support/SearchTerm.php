<?php

namespace App\Support;

/**
 * Pembersih kata kunci pencarian dari URL/form.
 */
class SearchTerm
{
    /**
     * Rapikan kata kunci: hanya teks (array dari ?search[]=x diabaikan), spasi ganda dirapatkan,
     * dipotong ke $max karakter. Hasil kosong berarti tidak ada pencarian.
     */
    public static function clean(mixed $value, int $max = 50): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        return mb_substr($value, 0, $max);
    }

    /**
     * Escape karakter khusus LIKE (% _ \) supaya dicari apa adanya. Tanpa ini, mencari "_" atau "%"
     * cocok dengan semua akun, dan "\" bisa merusak pola.
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /** Pola LIKE "mengandung": %kata%, sudah di-escape. */
    public static function contains(string $value): string
    {
        return '%' . static::escapeLike($value) . '%';
    }
}