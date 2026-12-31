@extends('layouts.app')

@section('title', $invoice->number)
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <x-page-header :title="$invoice->number" :crumbs="['Keuangan' => route('finance.index'), 'Tagihan' => route('finance.invoices.index')]" :description="$invoice->title">
        <x-slot:badge><x-status-badge type="invoice" :status="$invoice->display_status" /></x-slot:badge>
        <a href="{{ route('finance.invoices.print', $invoice) }}" class="btn-secondary"><x-icon name="printer" class="h-4 w-4" />Cetak / PDF</a>
        @if ($invoice->isDraft())
            <a href="{{ route('finance.invoices.edit', $invoice) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Ubah</a>
            <form method="POST" action="{{ route('finance.invoices.send', $invoice) }}">
                @csrf
                <button type="submit" class="btn-primary"><x-icon name="send" class="h-4 w-4" />Tandai terkirim</button>
            </form>
        @endif
    </x-page-header>

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <div class="min-w-0 space-y-4 xl:col-span-8">
            <section class="card overflow-hidden">
                <h2 class="card-title border-b border-line-soft px-5 py-4">Rincian</h2>
                <x-line-table :document="$invoice" />
            </section>

            <section class="card overflow-hidden">
                <h2 class="card-title border-b border-line-soft px-5 py-4">Pembayaran</h2>
                @if ($invoice->payments->isEmpty())
                    <p class="px-5 py-5 text-[13.5px] text-muted">{{ $invoice->isDraft() ? 'Tandai tagihan terkirim dulu, baru pembayarannya bisa dicatat.' : 'Belum ada pembayaran.' }}</p>
                @else
                    <x-finance.payment-rows :payments="$invoice->payments" />
                @endif
            </section>
        </div>

        <aside class="space-y-4 xl:col-span-4">
            @if ($invoice->canReceivePayment())
                <section class="card p-5">
                    <p class="text-xs font-semibold text-muted">Sisa tagihan</p>
                    <p class="mb-4 mt-1 text-[24px] font-bold tabular-nums text-ink">{{ \App\Support\Rupiah::format($invoice->outstanding()) }}</p>
                    <x-finance.payment-form :action="route('finance.invoices.pay', $invoice)" :nominal="$invoice->outstanding()" :accounts="$accounts" :account-id="$invoice->account_id" />
                </section>
            @elseif ($invoice->display_status === 'lunas')
                <section class="card flex items-center gap-3 p-5">
                    <span class="badge badge-green h-10 w-10 shrink-0 justify-center px-0"><x-icon name="check-circle" class="h-5 w-5" /></span>
                    <div>
                        <p class="text-[14px] font-semibold text-ink">Lunas</p>
                        <p class="text-xs text-muted">Pembayaran terakhir {{ $invoice->payments->last()?->entry_date->translatedFormat('d M Y') }}</p>
                    </div>
                </section>
            @endif

            <section class="card p-5">
                <h2 class="card-title mb-4">Informasi</h2>
                <x-detail-list :items="[
                    'Klien' => [$invoice->client->company ?: $invoice->client->name, route('clients.show', $invoice->client)],
                    'Proyek' => $invoice->project ? [$invoice->project->name, route('projects.finance', $invoice->project)] : null,
                    'Tahap' => $invoice->milestone?->title,
                    'Tanggal' => $invoice->issue_date->translatedFormat('d M Y'),
                    'Jatuh tempo' => $invoice->due_date->translatedFormat('d M Y'),
                    'Rekening tujuan' => $invoice->account?->name,
                ]" />
                @if ($invoice->notes)
                    <p class="mt-4 whitespace-pre-line border-t border-line-soft pt-4 text-[13.5px] leading-5 text-muted">{{ $invoice->notes }}</p>
                @endif
            </section>

            @if ($invoice->status === \App\Models\Invoice::STATUS_TERKIRIM && $invoice->payments->isEmpty())
                <x-confirm-form method="POST" :action="route('finance.invoices.cancel', $invoice)" title="Batalkan tagihan ini?" description="Tagihan keluar dari daftar piutang dan tidak bisa diaktifkan lagi. Nomornya tetap tersimpan sebagai riwayat." confirm-label="Batalkan tagihan" label="Batalkan tagihan" icon="x" class="btn-danger-soft" />
            @elseif ($invoice->isDraft())
                <x-confirm-form :action="route('finance.invoices.destroy', $invoice)" title="Hapus draf ini?" description="Draf belum dikirim ke klien, jadi aman dihapus." label="Hapus draf" />
            @endif
        </aside>
    </div>
</div>
@endsection
