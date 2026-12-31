<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Komisi {{ $client->referral_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 16px;
            background: #f9f6fe;
            color: #241642;
            font-family: ui-sans-serif, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.55;
        }
        .sheet {
            width: 100%;
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e5ddf2;
            border-radius: 14px;
            padding: 36px 40px;
            box-shadow: 0 12px 32px rgba(63, 17, 153, 0.08);
        }
        .top { display: flex; align-items: flex-start; justify-content: space-between; gap: 24px; border-bottom: 2px solid #7c35e0; padding-bottom: 20px; }
        .brand { font-size: 18px; font-weight: 700; letter-spacing: -0.02em; }
        .brand span { display: block; margin-top: 2px; font-size: 10px; font-weight: 600; letter-spacing: 0.12em; text-transform: uppercase; color: #6c608a; }
        .doc { text-align: right; }
        .doc strong { display: block; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
        .doc span { font-size: 11px; color: #6c608a; }
        h1 { margin: 26px 0 4px; font-size: 22px; letter-spacing: -0.02em; }
        .sub { margin: 0; color: #6c608a; font-size: 12px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px 28px; margin-top: 24px; }
        .label { font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #6c608a; }
        .value { margin-top: 2px; font-size: 13px; font-weight: 600; }
        .box { margin-top: 26px; border: 1px solid #e5ddf2; border-radius: 10px; overflow: hidden; }
        .row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 16px; border-bottom: 1px solid #f0eaf9; }
        .row:last-child { border-bottom: 0; }
        .row .label { letter-spacing: 0; text-transform: none; font-size: 12px; font-weight: 500; color: #4f426d; }
        .row .value { margin: 0; font-variant-numeric: tabular-nums; }
        .total { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-top: 18px; padding: 16px 20px; border-radius: 10px; background: #241642; color: #fff; }
        .total .label { color: #d6bdfa; }
        .total .amount { font-size: 22px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .note { margin-top: 24px; font-size: 10.5px; line-height: 1.7; color: #6c608a; border-top: 1px solid #f0eaf9; padding-top: 16px; }
        .badge { display: inline-block; margin-top: 4px; padding: 2px 8px; border-radius: 999px; background: #e3fcef; color: #006644; font-size: 10px; font-weight: 700; }
        .badge.pending { background: #fff7d6; color: #7f5f01; }
        .toolbar { max-width: 720px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { appearance: none; border: 1px solid #e5ddf2; background: #fff; color: #241642; border-radius: 8px; padding: 8px 14px; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn.primary { background: #7c35e0; border-color: #7c35e0; color: #fff; }
        @media (max-width: 560px) {
            .sheet { padding: 24px 20px; }
            .grid { grid-template-columns: 1fr; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: 0; box-shadow: none; max-width: none; padding: 0; }
        }
    </style>
</head>
<body>
    @php
        $outstanding = $client->commissionOutstanding();
        $paid = $client->commission_status === \App\Models\Client::COMMISSION_SUDAH && $outstanding === 0;
    @endphp

    <div class="toolbar">
        <a href="{{ route('referrals.index') }}" class="btn">Kembali</a>
        <button type="button" class="btn primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <main class="sheet">
        <div class="top">
            <div class="brand">
                Gercep Studio
                <span>Slip komisi referral</span>
            </div>
            <div class="doc">
                <strong>{{ $client->referral_code }}</strong>
                <span>Diterbitkan {{ now()->translatedFormat('d F Y') }}</span>
            </div>
        </div>

        <h1>{{ $client->name }}</h1>
        <p class="sub">{{ $client->company ?: 'Tanpa perusahaan' }} · {{ \App\Models\Client::STATUSES[$client->status] ?? $client->status }}</p>

        <div class="grid">
            <div>
                <div class="label">Pemberi referral</div>
                <div class="value">{{ $client->relation?->full_name ?: ($client->referred_by ?: '-') }}</div>
                @if ($client->relation?->company)
                    <div class="sub">{{ $client->relation->company }}</div>
                @endif
            </div>
            <div>
                <div class="label">Penerima komisi</div>
                <div class="value">{{ $client->commission_eligible_to ?: '-' }}</div>
            </div>
            <div>
                <div class="label">Kontak klien</div>
                <div class="value">{{ $client->whatsapp ?: '-' }}</div>
                <div class="sub">{{ $client->email ?: 'Tanpa email' }}</div>
            </div>
            <div>
                <div class="label">Tanggal masuk</div>
                <div class="value">{{ $client->created_at?->translatedFormat('d F Y') }}</div>
            </div>
        </div>

        <div class="box">
            <div class="row">
                <span class="label">Nilai proyek</span>
                <span class="value">Rp {{ number_format((float) $client->commissionBase(), 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span class="label">Rate komisi</span>
                <span class="value">{{ rtrim(rtrim(number_format((float) $client->commission_rate, 2, ',', '.'), '0'), ',') }}%</span>
            </div>
            <div class="row">
                <span class="label">Status komisi</span>
                <span class="value">
                    {{ \App\Models\Client::COMMISSION_STATUSES[$client->commission_status] ?? '-' }}
                    @if ($paid)
                        <span class="badge">Lunas</span>
                    @else
                        <span class="badge pending">Menunggu</span>
                    @endif
                </span>
            </div>
            <div class="row">
                <span class="label">Sudah dibayar</span>
                <span class="value">Rp {{ number_format((float) $client->commission_paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span class="label">Sisa komisi</span>
                <span class="value">Rp {{ number_format($outstanding, 0, ',', '.') }}</span>
            </div>
            <div class="row">
                <span class="label">Tanggal dibayar</span>
                <span class="value">{{ $client->commission_paid_date?->translatedFormat('d F Y') ?? 'Belum dibayar' }}</span>
            </div>
        </div>

        <div class="total">
            <span class="label">Total komisi</span>
            <span class="amount">Rp {{ number_format((float) $client->commissionAmount(), 0, ',', '.') }}</span>
        </div>

        <p class="note">
            Slip ini dibuat otomatis dari data pipeline referral Gercep Studio. Nominal komisi dihitung dari nilai kontrak proyek dikali rate komisi.
            Simpan slip ini sebagai bukti internal pembayaran komisi referral.
        </p>
    </main>
</body>
</html>
