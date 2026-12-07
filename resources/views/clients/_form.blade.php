@php
    $isEdit = $client->exists;
    $nextFollowUp = old('next_follow_up_date', $client->next_follow_up_date?->format('Y-m-d'));
@endphp

<div
    class="grid gap-4 xl:grid-cols-12"
    x-data="{
        source: @js(old('source', $client->source ?? 'direct')),
        projectValue: @js((float) old('project_value', $client->project_value ?? 0)),
        rate: @js((float) old('commission_rate', $client->commission_rate ?? 10)),
        get commissionAmount() {
            return (Number(this.projectValue) || 0) * ((Number(this.rate) || 0) / 100);
        },
        formatRupiah(value) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value) || 0);
        }
    }"
>
    <div class="space-y-4 xl:col-span-8">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600">
                    <x-icon name="user" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Informasi klien</h2>
                    <p class="text-[11px] text-muted">Data utama dan kontak yang bisa dihubungi.</p>
                </div>
            </div>
            <div class="field-section grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="label">Nama klien <span class="text-danger">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $client->name) }}" required maxlength="120" class="input @error('name') border-danger @enderror" placeholder="Nama lengkap">
                    <x-field-error name="name" />
                </div>
                <div>
                    <label for="company" class="label">Perusahaan</label>
                    <input id="company" name="company" type="text" value="{{ old('company', $client->company) }}" maxlength="160" class="input @error('company') border-danger @enderror" placeholder="Nama perusahaan / brand">
                    <x-field-error name="company" />
                </div>
                <div>
                    <label for="whatsapp" class="label">Nomor WhatsApp <span class="text-danger">*</span></label>
                    <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $client->whatsapp) }}" required maxlength="30" class="input @error('whatsapp') border-danger @enderror" placeholder="+62 812-3456-7890">
                    <x-field-error name="whatsapp" />
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $client->email) }}" maxlength="160" class="input @error('email') border-danger @enderror" placeholder="nama@perusahaan.com">
                    <x-field-error name="email" />
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]">
                    <x-icon name="file-text" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Kebutuhan &amp; catatan</h2>
                    <p class="text-[11px] text-muted">Konteks penting untuk tim — tidak pernah tampil di halaman publik.</p>
                </div>
            </div>
            <div class="field-section">
                <label for="needs_notes" class="label">Kebutuhan / catatan internal</label>
                <textarea id="needs_notes" name="needs_notes" rows="6" maxlength="5000" class="textarea @error('needs_notes') border-danger @enderror" placeholder="Apa yang dibutuhkan klien? Catat konteks, preferensi, dan hal penting lainnya...">{{ old('needs_notes', $client->needs_notes) }}</textarea>
                <x-field-error name="needs_notes" />
                <p class="help-text">Catatan ini hanya dapat dilihat oleh tim internal yang sudah login.</p>
            </div>
        </section>

        @if ($isEdit)
            <section class="card border-dashed bg-[#FAFBFC] p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-7 w-7 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm">
                            <x-icon name="folder" class="h-4 w-4" />
                        </span>
                        <div>
                            <p class="text-[12px] font-semibold text-ink">Sudah deal? Lanjutkan ke proyek.</p>
                            <p class="text-[10.5px] leading-5 text-muted">Buat proyek baru yang otomatis terhubung dengan klien ini.</p>
                        </div>
                    </div>
                    <a href="{{ route('projects.create', ['client_id' => $client->id]) }}" class="btn-secondary btn-sm self-start sm:self-auto">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        Buat proyek
                    </a>
                </div>
            </section>
        @endif
    </div>

    <div class="space-y-4 xl:col-span-4">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#F1F2F4] text-subtle">
                    <x-icon name="target" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Status &amp; pipeline</h2>
                    <p class="text-[11px] text-muted">Posisi klien saat ini.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="status" class="label">Status <span class="text-danger">*</span></label>
                    <select id="status" name="status" required class="select @error('status') border-danger @enderror">
                        @foreach (\App\Models\Client::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $client->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="status" />
                </div>
                <div>
                    <label for="source" class="label">Sumber <span class="text-danger">*</span></label>
                    <select id="source" name="source" x-model="source" required class="select @error('source') border-danger @enderror">
                        @foreach (\App\Models\Client::SOURCES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="source" />
                </div>
                <div>
                    <label for="next_follow_up_date" class="label">Follow-up berikutnya</label>
                    <input id="next_follow_up_date" name="next_follow_up_date" type="date" value="{{ $nextFollowUp }}" class="input @error('next_follow_up_date') border-danger @enderror">
                    <x-field-error name="next_follow_up_date" />
                    <p class="help-text">Tanggal ini muncul di pengingat dashboard saat sudah lewat.</p>
                </div>
            </div>
        </section>

        <section class="card" x-show="source === 'referral'" x-cloak>
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]">
                    <x-icon name="sparkles" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Referral &amp; komisi</h2>
                    <p class="text-[11px] text-muted">Hanya untuk klien dari referral.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="referred_by" class="label">Direferensikan oleh</label>
                    <input id="referred_by" name="referred_by" type="text" value="{{ old('referred_by', $client->referred_by) }}" maxlength="120" class="input @error('referred_by') border-danger @enderror" placeholder="Nama perujuk">
                    <x-field-error name="referred_by" />
                </div>
                <div>
                    <label for="commission_eligible_to" class="label">Penerima komisi</label>
                    <input id="commission_eligible_to" name="commission_eligible_to" type="text" value="{{ old('commission_eligible_to', $client->commission_eligible_to) }}" maxlength="120" class="input @error('commission_eligible_to') border-danger @enderror" placeholder="Nama penerima komisi">
                    <x-field-error name="commission_eligible_to" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="project_value" class="label">Nilai proyek (Rp)</label>
                        <input id="project_value" name="project_value" type="number" min="0" step="1000" x-model.number="projectValue" value="{{ old('project_value', $client->project_value) }}" class="input @error('project_value') border-danger @enderror" placeholder="45000000">
                        <x-field-error name="project_value" />
                    </div>
                    <div>
                        <label for="commission_rate" class="label">Rate (%)</label>
                        <input id="commission_rate" name="commission_rate" type="number" min="0" max="100" step="0.5" x-model.number="rate" value="{{ old('commission_rate', $client->commission_rate ?? 10) }}" class="input @error('commission_rate') border-danger @enderror">
                        <x-field-error name="commission_rate" />
                    </div>
                </div>
                <div class="rounded-lg border border-purple-soft bg-purple-soft/60 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10.5px] font-semibold text-[#5E4DB2]">Komisi dihitung</span>
                        <span class="text-[13px] font-bold tabular-nums text-[#5E4DB2]" x-text="formatRupiah(commissionAmount)">Rp 0</span>
                    </div>
                    <p class="mt-1 text-[10px] leading-4 text-[#5E4DB2]/70">Rate default 10% dari nilai proyek. Status komisi dapat diperbarui kapan saja.</p>
                </div>
                <div>
                    <label for="commission_status" class="label">Status komisi</label>
                    <select id="commission_status" name="commission_status" class="select @error('commission_status') border-danger @enderror">
                        @foreach (\App\Models\Client::COMMISSION_STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('commission_status', $client->commission_status ?? 'belum_dibayar') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="commission_status" />
                </div>
            </div>
        </section>

        <section class="card p-4">
            <div class="flex flex-col gap-2">
                <button type="submit" class="btn-primary w-full justify-center">
                    <x-icon name="check" class="h-4 w-4" />
                    {{ $isEdit ? 'Simpan perubahan' : 'Simpan klien' }}
                </button>
                <a href="{{ $isEdit ? route('clients.show', $client) : route('clients.index') }}" class="btn-secondary w-full justify-center">Batal</a>
            </div>
            <p class="mt-3 flex items-start gap-1.5 text-[10px] leading-4 text-faint">
                <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
                Data komisi dan catatan internal tidak akan pernah ditampilkan pada tautan publik.
            </p>
        </section>
    </div>
</div>
