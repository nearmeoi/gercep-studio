<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Pasal kontrak klien ditulis sebagai teks biasa: baris pertama judul pasal,
 * baris berikutnya ayat, dan baris kosong memisahkan pasal.
 */
final class AgreementTerms
{
    public const DEFAULT = <<<'TEXT'
        Hak dan Kewajiban Pihak Pertama
        Mengerjakan pekerjaan sesuai lingkup dan jadwal yang disepakati.
        Menyampaikan perkembangan pekerjaan secara berkala kepada Pihak Kedua.
        Memperbaiki hasil pekerjaan yang tidak sesuai dengan lingkup yang disepakati.
        Berhak menerima pembayaran sesuai nilai dan ketentuan dalam perjanjian ini.
        Berhak memperoleh data, materi, dan akses yang diperlukan dari Pihak Kedua.

        Hak dan Kewajiban Pihak Kedua
        Membayar pekerjaan sesuai nilai dan ketentuan dalam perjanjian ini.
        Menyediakan data, materi, dan akses yang diperlukan tepat waktu.
        Memberikan tanggapan atau persetujuan atas hasil pekerjaan dalam waktu yang wajar.
        Berhak menerima hasil pekerjaan sesuai lingkup yang disepakati.
        Berhak memperoleh informasi perkembangan pekerjaan dan mengajukan perbaikan dalam lingkup yang disepakati.

        Perubahan Pekerjaan
        Permintaan di luar lingkup pekerjaan dibicarakan lebih dulu dan dapat mengubah nilai serta jadwal.
        Perubahan berlaku setelah disetujui kedua pihak secara tertulis.

        Hasil Pekerjaan dan Kerahasiaan
        Hak penggunaan hasil pekerjaan beralih kepada Pihak Kedua setelah seluruh pembayaran lunas.
        Kedua pihak menjaga kerahasiaan data dan informasi yang diperoleh selama kerja sama.

        Keadaan Kahar dan Pengakhiran
        Keterlambatan akibat kejadian di luar kendali, seperti bencana alam atau gangguan umum, tidak dianggap sebagai pelanggaran selama segera diberitahukan.
        Bila perjanjian diakhiri sebelum selesai, pekerjaan yang sudah dilaksanakan tetap dibayar sesuai kemajuannya.

        Penyelesaian Perselisihan
        Perselisihan diselesaikan lebih dulu secara musyawarah.
        Bila tidak tercapai kesepakatan, kedua pihak menyelesaikannya sesuai hukum yang berlaku di Indonesia.
        TEXT;

    /**
     * @return Collection<int, array{title: string, points: list<string>}>
     */
    public static function articles(string $terms): Collection
    {
        return collect(preg_split('/\R\s*\R/', trim($terms)))
            ->map(fn (string $block): array => array_values(array_filter(array_map('trim', preg_split('/\R/', $block)), 'strlen')))
            ->filter()
            ->map(fn (array $lines): array => ['title' => $lines[0], 'points' => array_slice($lines, 1)])
            ->values();
    }
}
