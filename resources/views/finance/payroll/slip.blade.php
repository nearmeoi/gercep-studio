@extends('layouts.print')

@section('title', 'Slip gaji '.$item->user->name.' '.$item->run->period_label)
@section('back', $back)

@section('doc')
    <h1>Slip gaji</h1>
    <p>{{ $item->run->period_label }}</p>
    @if ($item->run->isDraft())
        <span class="stamp warn">DRAF</span>
    @endif
@endsection

@section('content')
    <div class="grid">
        <div>
            <div class="label">Nama</div>
            <div class="value">{{ $item->user->name }}<small>{{ $item->user->employee_code }}</small></div>
        </div>
        <div>
            <div class="label">Tanggal bayar</div>
            <div class="value">{{ $item->run->paid_date?->translatedFormat('d F Y') ?? 'Belum dibayar' }}</div>
        </div>
    </div>
    <table>
        <thead><tr><th>Komponen</th><th class="num">Nominal</th></tr></thead>
        <tbody>
            <tr><td>Gaji pokok</td><td class="num">{{ \App\Support\Rupiah::format($item->base_salary) }}</td></tr>
            @foreach (['Tunjangan' => $item->allowance, 'Bonus' => $item->bonus] as $label => $amount)
                @if ($amount > 0)
                    <tr><td>{{ $label }}</td><td class="num">{{ \App\Support\Rupiah::format($amount) }}</td></tr>
                @endif
            @endforeach
            @if ($item->deduction > 0)
                <tr><td>Potongan</td><td class="num">− {{ \App\Support\Rupiah::format($item->deduction) }}</td></tr>
            @endif
        </tbody>
    </table>
    <div class="sums"><div class="grand"><span>Diterima</span><span>{{ \App\Support\Rupiah::format($item->net) }}</span></div></div>
    @if ($item->notes)
        <div class="note">{{ $item->notes }}</div>
    @endif
@endsection
