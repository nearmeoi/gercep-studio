@extends('layouts.app')

@section('title', $invoice->exists ? 'Ubah '.$invoice->number : 'Tagihan baru')
@section('section', 'Keuangan')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <x-page-header :title="$invoice->exists ? 'Ubah '.$invoice->number : 'Tagihan baru'" :crumbs="['Keuangan' => route('finance.index'), 'Tagihan' => route('finance.invoices.index')]" description="Tersimpan sebagai draf dulu, jadi masih bisa diperiksa sebelum dikirim." />

    <form
        method="POST"
        action="{{ $invoice->exists ? route('finance.invoices.update', $invoice) : route('finance.invoices.store') }}"
        class="card flex flex-col gap-5 p-5 sm:p-6"
        x-data="{
            client: @js((string) old('client_id', $invoice->client_id)),
            project: @js((string) old('project_id', $invoice->project_id)),
            milestone: @js((string) old('milestone_id', $invoice->milestone_id)),
            projects: @js($projects->map(fn ($item) => ['id' => (string) $item->id, 'name' => $item->name, 'client' => (string) $item->client_id])),
            milestones: @js($milestones->map(fn ($item) => ['id' => (string) $item->id, 'project' => (string) $item->project_id, 'title' => $item->title, 'amount' => (int) $item->amount])),
            get clientProjects() { return this.projects.filter(p => !this.client || !p.client || p.client === this.client); },
            get stages() { return this.milestones.filter(m => m.project === this.project); },
            pickClient() { if (!this.clientProjects.some(p => p.id === this.project)) this.pickProject(''); },
            pickProject(id) { this.project = id; this.milestone = ''; const p = this.projects.find(p => p.id === id); if (p && p.client) this.client = p.client; },
            pickStage(id) { this.milestone = id; const m = this.milestones.find(m => m.id === id); if (!m) return; if (!this.$refs.title.value) this.$refs.title.value = m.title; this.$dispatch('fill-price', { description: m.title, price: m.amount }); }
        }"
    >
        @csrf
        @if ($invoice->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="client_id" class="label">Klien</label>
                <select id="client_id" name="client_id" class="select" x-model="client" @change="pickClient()" required>
                    <option value="">Pilih klien</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}">{{ $client->company ? $client->company.' — '.$client->name : $client->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="client_id" />
            </div>
            <div>
                <label for="project_id" class="label">Proyek (opsional)</label>
                <select id="project_id" name="project_id" class="select" @change="pickProject($event.target.value)">
                    <option value="">Tanpa proyek</option>
                    <template x-for="item in clientProjects" :key="item.id">
                        <option :value="item.id" x-text="item.name" :selected="item.id === project"></option>
                    </template>
                </select>
                <x-field-error name="project_id" />
            </div>
            <div x-show="stages.length > 0" x-cloak class="sm:col-span-2">
                <label for="milestone_id" class="label">Untuk tahap (opsional)</label>
                <select id="milestone_id" name="milestone_id" class="select" @change="pickStage($event.target.value)">
                    <option value="">Bukan untuk tahap tertentu</option>
                    <template x-for="item in stages" :key="item.id">
                        <option :value="item.id" x-text="item.title" :selected="item.id === milestone"></option>
                    </template>
                </select>
                <x-field-error name="milestone_id" />
            </div>
            <div class="sm:col-span-2">
                <label for="title" class="label">Judul tagihan</label>
                <input id="title" name="title" type="text" maxlength="160" class="input" x-ref="title" value="{{ old('title', $invoice->title) }}" placeholder="Contoh: Termin 1 pembuatan website" required>
                <x-field-error name="title" />
            </div>
            <div>
                <label for="issue_date" class="label">Tanggal tagihan</label>
                <input id="issue_date" name="issue_date" type="date" class="input tabular-nums" value="{{ old('issue_date', $invoice->issue_date->format('Y-m-d')) }}" required>
                <x-field-error name="issue_date" />
            </div>
            <div>
                <label for="due_date" class="label">Jatuh tempo</label>
                <input id="due_date" name="due_date" type="date" class="input tabular-nums" value="{{ old('due_date', $invoice->due_date->format('Y-m-d')) }}" required>
                <x-field-error name="due_date" />
            </div>
        </div>

        <div class="border-t border-line-soft pt-5">
            <h2 class="card-title mb-3">Rincian</h2>
            <x-line-items :items="$invoice->items" />
        </div>

        <div class="grid gap-4 border-t border-line-soft pt-5 sm:grid-cols-2">
            <div>
                <label for="account_id" class="label">Rekening tujuan pembayaran</label>
                <select id="account_id" name="account_id" class="select">
                    <option value="">Tidak dicantumkan</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((int) old('account_id', $invoice->account_id) === $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
                <p class="help-text">Nomor rekeningnya tercetak di tagihan.</p>
                <x-field-error name="account_id" />
            </div>
            <div>
                <label for="notes" class="label">Catatan untuk klien (opsional)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000" class="textarea min-h-[84px]">{{ old('notes', $invoice->notes) }}</textarea>
                <x-field-error name="notes" />
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
            <a href="{{ $invoice->exists ? route('finance.invoices.show', $invoice) : route('finance.invoices.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan draf</button>
        </div>
    </form>
</div>
@endsection
