@extends('layouts.print')

@php
    use App\Support\Rupiah;

    $project = $contract->project;
    $client = $project?->client;
    $quote = $project?->quote;
    $blank = '................................................';
    $scope = $quote ? $quote->lines()->pluck('description') : collect(preg_split('/\R/', (string) $project?->in_scope))->filter();
    $start = $project->start_date ?? $contract->start_date;
    $end = $contract->end_date ?? $project?->deadline;

    // Pasal awal disusun dari data proyek; pasal berikutnya dari teks yang bisa diubah.
    $articles = collect([
        ['title' => 'Lingkup Pekerjaan', 'points' => array_filter([
            'Pihak Kedua menunjuk Pihak Pertama untuk mengerjakan "'.($project->name ?? $contract->title).'", dan Pihak Pertama menerima penunjukan itu.',
            $scope->isNotEmpty() ? 'Pekerjaan meliputi: '.$scope->implode('; ').'.' : null,
        ])],
        ['title' => 'Nilai dan Pembayaran', 'points' => array_filter([
            $contract->value ? 'Nilai pekerjaan disepakati sebesar '.Rupiah::format($contract->value).' ('.Rupiah::words($contract->value).' rupiah).' : 'Nilai pekerjaan mengikuti penawaran yang disetujui kedua pihak.',
            'Pembayaran dilakukan sesuai tagihan yang diterbitkan Pihak Pertama.',
            $quote?->notes ? 'Ketentuan dalam penawaran '.$quote->number.' ikut berlaku: '.trim(preg_replace('/\s*\R\s*/', ' ', $quote->notes)) : null,
        ])],
        ['title' => 'Jangka Waktu', 'points' => [
            'Pekerjaan dimulai pada '.$start->translatedFormat('d F Y').($end ? ' dan selesai paling lambat '.$end->translatedFormat('d F Y').'.' : ' dan berakhir saat seluruh pekerjaan diserahterimakan.'),
        ]],
    ])->concat($contract->articles());

    $parties = [
        'Pihak Pertama' => ['name' => $contract->signer?->name ?? $blank, 'company' => $company['company_name'], 'address' => $company['company_address'] ?: $blank],
        'Pihak Kedua' => ['name' => $client->name ?? $contract->party_name, 'company' => $client?->company, 'address' => $client?->address ?: $blank],
    ];
@endphp

@section('title', 'Perjanjian '.$contract->number)
@section('back', $project && auth()->user()->can('viewDocuments', $project) ? route('projects.archive', $project) : route('contracts.show', $contract))

@section('doc')
    <h1>Surat Perjanjian Kerja Sama</h1>
    <p>{{ $contract->number }}</p>
@endsection

@section('content')
    <style>
        .agree p { margin: 14px 0 0; }
        .agree h2 { margin: 20px 0 0; font-size: 13.5px; text-align: center; break-after: avoid; }
        .agree h2 small { display: block; font-size: 12px; font-weight: 400; color: #4f426d; }
        .agree ol { margin: 8px 0 0; padding-left: 22px; }
        .agree li { margin-top: 4px; padding-left: 4px; break-inside: avoid; }
        .agree .party { display: grid; grid-template-columns: 110px 1fr; gap: 3px 12px; margin-top: 10px; break-inside: avoid; }
        .agree .party span:nth-child(odd) { color: #6c608a; }
        .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 28px; text-align: center; break-inside: avoid; }
        .stamp-box { display: flex; align-items: center; justify-content: center; width: 104px; height: 76px; margin: 12px auto; border: 1px dashed #a897c6; border-radius: 6px; font-size: 10.5px; line-height: 1.4; color: #6c608a; }
        .sign .name { border-top: 1px solid #241642; padding-top: 5px; font-weight: 600; }
        .sign .name small { display: block; font-weight: 400; color: #4f426d; }
    </style>
    <div class="agree">
        <p>Pada hari {{ $contract->start_date->translatedFormat('l') }}, tanggal {{ $contract->start_date->translatedFormat('d F Y') }}, yang bertanda tangan di bawah ini:</p>
        @foreach ($parties as $label => $party)
            <div class="party">
                <span>Nama</span><b>{{ $party['name'] }}</b>
                @if ($party['company'])<span>Mewakili</span><span style="color: inherit">{{ $party['company'] }}</span>@endif
                <span style="color: #6c608a">Alamat</span><span style="color: inherit">{{ $party['address'] }}</span>
            </div>
            <p style="margin-top: 4px">selanjutnya disebut <b>{{ $label }}</b>.</p>
        @endforeach
        <p>Kedua pihak sepakat mengikat diri dalam perjanjian kerja sama dengan ketentuan berikut.</p>

        @foreach ($articles as $article)
            <h2>Pasal {{ $loop->iteration }}<small>{{ $article['title'] }}</small></h2>
            @if (count($article['points']) === 1)
                <p style="margin-top: 8px">{{ collect($article['points'])->first() }}</p>
            @else
                <ol>@foreach ($article['points'] as $point)<li>{{ $point }}</li>@endforeach</ol>
            @endif
        @endforeach

        <p>Perjanjian ini dibuat rangkap dua, bermeterai cukup, dan masing-masing mempunyai kekuatan hukum yang sama. Kedua pihak menandatanganinya dalam keadaan sadar dan tanpa paksaan.</p>

        <div class="sign">
            @foreach ($parties as $label => $party)
                <div>
                    <b>{{ $label }}</b>
                    <div class="stamp-box">Meterai<br>Rp10.000</div>
                    <div class="name">{{ $party['name'] }}@if ($party['company'])<small>{{ $party['company'] }}</small>@endif</div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
