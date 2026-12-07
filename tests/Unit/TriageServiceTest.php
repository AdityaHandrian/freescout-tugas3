<?php

namespace Tests\Unit;

use App\Fp\Triage\TriageService;
use Tests\TestCase;

/**
 * FP EPL: keyword rules of the auto triage (no database).
 */
class TriageServiceTest extends TestCase
{
    protected function service()
    {
        return new TriageService(
            [4 => ['urgent', 'tidak bisa login'], 3 => ['refund', 'rusak'], 1 => ['saran']],
            ['Pembayaran' => ['bayar', 'refund'], 'Akun' => ['login', 'akun'], 'Pengiriman' => ['kirim']]
        );
    }

    public function testHighestMatchingLevelWins(): void
    {
        $r = $this->service()->analyze('Refund dan URGENT', 'Barang rusak');
        $this->assertSame(4, $r['priority']);
        $this->assertSame(['urgent'], $r['keywords']);
    }

    public function testPhraseAndTags(): void
    {
        $r = $this->service()->analyze('Masalah akun', 'Saya tidak bisa login sejak kemarin.');
        $this->assertSame(4, $r['priority']);
        $this->assertSame(['tidak bisa login'], $r['keywords']);
        $this->assertSame(['Akun'], $r['tags']);
    }

    public function testNoRuleMeansNoPriority(): void
    {
        $r = $this->service()->analyze('Pertanyaan', 'Jam buka toko?');
        $this->assertNull($r['priority']);
        $this->assertSame([], $r['keywords']);
        $this->assertSame([], $r['tags']);
    }

    /**
     * Whole words only: "kirim" must not match "pengiriman", "bayar" not "pembayaran".
     */
    public function testWholeWordsOnly(): void
    {
        $r = $this->service()->analyze('Info pengiriman', 'Status pembayaran saya?');
        $this->assertSame([], $r['tags']);

        $r = $this->service()->analyze('Kirim ulang', 'Tolong kirim, sudah bayar.');
        $this->assertSame(['Pembayaran', 'Pengiriman'], $r['tags']);
    }

    public function testHtmlAndCaseAreIgnored(): void
    {
        $r = $this->service()->analyze('', '<p><b>REFUND</b>&nbsp;tolong</p>');
        $this->assertSame(3, $r['priority']);
        $this->assertSame(['Pembayaran'], $r['tags']);
    }

    public function testLowPriority(): void
    {
        $r = $this->service()->analyze('Saran', 'Saran fitur baru.');
        $this->assertSame(1, $r['priority']);
    }
}
