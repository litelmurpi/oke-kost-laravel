<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi {{ $invoice->code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2421; font-size: 12px; margin: 28px; line-height: 1.5; }
        .header { border-bottom: 2px solid #2f5d4e; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; color: #2f5d4e; }
        .sub { color: #50554f; font-size: 11px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; background: #e2ede6; color: #2c5d4b; font-weight: bold; font-size: 11px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta-table td { padding: 4px 0; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items-table th, .items-table td { padding: 8px 6px; border-bottom: 1px solid #e7e1d6; text-align: left; }
        .items-table th { background: #f6f3ee; font-size: 11px; color: #50554f; text-transform: uppercase; }
        .right { text-align: right !important; }
        .total-row td { border-top: 2px solid #1f2421; border-bottom: 0; font-weight: bold; font-size: 14px; padding-top: 10px; }
        .footer { margin-top: 32px; font-size: 11px; color: #66665d; border-top: 1px dashed #d8d0c1; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="padding-right: 10px; vertical-align: middle;">
                                <img src="{{ public_path('images/oke-kost-logo.png') }}" alt="OKE kost" style="height: 36px; width: auto;">
                            </td>
                            <td style="vertical-align: middle;">
                                <div class="brand">{{ $property->name }}</div>
                                <div class="sub">{{ $property->address }}</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="right">
                    <span class="badge">LUNAS</span><br>
                    <span class="sub">No. Kuitansi: <strong>{{ $invoice->code }}</strong></span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;">
                <strong>Diterima dari:</strong><br>
                {{ $tenant->name }}<br>
                Kamar {{ $room->room_number }} · {{ $tenant->phone }}
            </td>
            <td class="right" style="width: 50%;">
                <strong>Detail Pembayaran:</strong><br>
                Tanggal Lunas: {{ \App\Support\Format::date($invoice->paid_at) }}<br>
                Metode: {{ $invoice->paid_via === 'cash' ? 'Tunai' : ($invoice->paid_via === 'deposit' ? 'Potong Deposit' : 'Transfer Bank') }}
            </td>
        </tr>
    </table>

    <p><strong>{{ $title }}</strong> (Periode {{ \App\Support\Format::date($invoice->period_start) }} – {{ \App\Support\Format::date($invoice->period_end) }})</p>

    <table class="items-table">
        <thead>
            <tr>
                <th>Rincian Tagihan</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>
                        {{ $item->label }}
                        @if($item->hint)
                            <br><span class="sub">{{ $item->hint }}</span>
                        @endif
                    </td>
                    <td class="right">{{ \App\Support\Format::rupiah($item->amount) }}</td>
                </tr>
            @endforeach
            @if($invoice->late_fee_waived)
                <tr>
                    <td>Denda keterlambatan <span class="sub">(Dihapuskan pemilik)</span></td>
                    <td class="right">Rp0</td>
                </tr>
            @elseif($lateFee > 0)
                <tr>
                    <td>Denda keterlambatan</td>
                    <td class="right">{{ \App\Support\Format::rupiah($lateFee) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td>Total Dibayarkan</td>
                <td class="right">{{ \App\Support\Format::rupiah($total) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Kuitansi digital ini diterbitkan otomatis oleh sistem OkeKost untuk {{ $property->name }} (Pemilik: {{ $property->owner->user->name }}). Sah sebagai bukti pembayaran sewa kamar.
    </div>
</body>
</html>
