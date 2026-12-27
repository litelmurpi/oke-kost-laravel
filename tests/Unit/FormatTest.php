<?php

namespace Tests\Unit;

use App\Support\Format;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_rupiah_dan_singkat(): void
    {
        $this->assertSame('Rp1.017.416', Format::rupiah(1017416));
        $this->assertSame('−Rp50.000', Format::rupiah(-50000));
        $this->assertSame('+Rp25.000', Format::rupiah(25000, true));
        $this->assertSame('Rp850 rb', Format::rupiahShort(850000));
        $this->assertSame('Rp18,2 jt', Format::rupiahShort(18240000));
    }

    public function test_format_tanggal_indonesia(): void
    {
        $this->assertSame('16 Okt 2026', Format::date('2026-10-16'));
        $this->assertSame('Jumat, 16 Okt 2026', Format::dateLong('2026-10-16'));
        $this->assertSame('Oktober 2026', Format::month('2026-10-16'));
    }

    public function test_relative_due(): void
    {
        $this->assertSame(['label' => '4 hari lagi', 'days' => 4, 'tone' => 'soon'], Format::relativeDue('2026-10-20', '2026-10-16'));
        $this->assertSame('normal', Format::relativeDue('2026-11-20', '2026-10-16')['tone']);
        $this->assertSame('Jatuh tempo hari ini', Format::relativeDue('2026-10-16', '2026-10-16')['label']);
        $this->assertSame('Besok jatuh tempo', Format::relativeDue('2026-10-17', '2026-10-16')['label']);
        $this->assertSame('Telat 1 hari', Format::relativeDue('2026-10-15', '2026-10-16')['label']);
        $this->assertSame('late', Format::relativeDue('2026-10-15', '2026-10-16')['tone']);
    }

    public function test_ago(): void
    {
        $now = CarbonImmutable::parse('2026-10-16T13:16:00', 'Asia/Jakarta');
        $this->assertSame('25 mnt lalu', Format::ago('2026-10-16T12:51:00', $now));
        $this->assertSame('3 jam lalu', Format::ago('2026-10-16T10:16:00', $now));
        $this->assertSame('2 hari lalu', Format::ago('2026-10-14T13:16:00', $now));
    }

    public function test_helper_nama_dan_nomor(): void
    {
        $this->assertSame('AF', Format::initials('Aulia Fitri'));
        $this->assertSame('RI', Format::initials('Rizky'));
        $this->assertSame('Aulia F.', Format::shortName('Aulia Fitri Ramadhani'));
        $this->assertSame('0812 •••• 4471', Format::maskPhone('0812-3456-4471'));
        $this->assertSame('1234 5678 90', Format::groupDigits('1234567890'));
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', Format::generateActivationCode());
    }
}
