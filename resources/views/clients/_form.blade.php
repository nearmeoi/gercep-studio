@php
    $isEdit = $client->exists;
    $nextFollowUp = old('next_follow_up_date', $client->next_follow_up_date?->format('Y-m-d'));
@endphp

<div
    class="grid gap-4 xl:grid-cols-12"
    x-data="{
        source: @js(old('source', $client->source ?? 'direct')),
        relationId: @js((string) old('relation_id', $client->relation_id ?? '')),
        projectValue: @js((float) old('project_value', $client->project_value ?? 0)),
        rate: @js((float) old('commission_rate', $client->commission_rate ?? 10)),
        applyRelation(event) {
            const name = event.target.selectedOptions[0]?.dataset.name || '';

            if (name === '') {
                return;
            }

            this.$refs.referredBy.value = name;
            this.$refs.commissionTo.value = name;
        },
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
                <x-icon name="user" class="h-4 w-4 shrink-0 text-faint" />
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
                    <label for="whatsapp" class="label">Nomor WhatsApp</label>
                    <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $client->whatsapp) }}" maxlength="30" class="input @error('whatsapp') border-danger @enderror" placeholder="+62 812-3456-7890">
                    <x-field-error name="whatsapp" />
                    <p class="help-text">Opsional. Tombol Hubungi WA disembunyikan jika nomor kosong.</p>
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
                <x-icon name="briefcase" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Calon proyek</h2>
                    <p class="text-[11px] text-muted">Dipakai untuk mengisi form saat klien berstatus Deal.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="prospective_project_name" class="label">Nama calon proyek</label>
                    <input id="prospective_project_name" name="prospective_project_name" type="text" value="{{ old('prospective_project_name', $client->prospective_project_name) }}" maxlength="160" class="input @error('prospective_project_name') border-danger @enderror" placeholder="Contoh: Website Company Profile">
                    <x-field-error name="prospective_project_name" />
                </div>
                <div>
                    <label for="prospective_project_description" class="label">Deskripsi calon proyek</label>
                    <textarea id="prospective_project_description" name="prospective_project_description" rows="4" maxlength="5000" class="textarea @error('prospective_project_description') border-danger @enderror" placeholder="Gambaran singkat proyek yang diinginkan klien...">{{ old('prospective_project_description', $client->prospective_project_description) }}</textarea>
                    <x-field-error name="prospective_project_description" />
                    <p class="help-text">Opsional, boleh dikosongkan saat negosiasi. Data ini tidak tampil di halaman publik.</p>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="file-text" class="h-4 w-4 shrink-0 text-faint" />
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

        @if ($isEdit && $client->status === \App\Models\Client::STATUS_DEAL)
            <section class="card border-dashed bg-[#FAFBFC] p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="folder" class="mt-0.5 h-4 w-4 shrink-0 text-faint" />
                        <div>
                            @if ($hasConvertedProject ?? false)
                                <p class="text-[12px] font-semibold text-ink">Klien ini sudah dikonversi menjadi proyek.</p>
                                <p class="text-[10.5px] leading-5 text-muted">Buka proyek hasil konversi untuk melihat progres dan detail pekerjaan.</p>
                            @else
                                <p class="text-[12px] font-semibold text-ink">Sudah deal? Lanjutkan ke proyek.</p>
                                <p class="text-[10.5px] leading-5 text-muted">Nama dan deskripsi proyek akan terisi dari data calon proyek dan bisa diedit sebelum disimpan.</p>
                            @endif
                        </div>
                    </div>
                    @if ($hasConvertedProject ?? false)
                        @if ($client->convertedProject)
                            <a href="{{ route('projects.show', $client->convertedProject) }}" class="btn-secondary btn-sm self-start sm:self-auto">
                                <x-icon name="external-link" class="h-3.5 w-3.5" />
                                Lihat proyek
                            </a>
                        @else
                            <span class="badge badge-green self-start sm:self-auto">Sudah dikonversi</span>
                        @endif
                    @else
                        <a href="{{ route('clients.projects.create', $client) }}" class="btn-secondary btn-sm self-start sm:self-auto">
                            <x-icon name="plus" class="h-3.5 w-3.5" />
                            Jadikan Proyek
                        </a>
                    @endif
                </div>
            </section>
        @endif
    </div>

    <div class="space-y-4 xl:col-span-4">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="target" class="h-4 w-4 shrink-0 text-faint" />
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
                <x-icon name="sparkles" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Referral &amp; komisi</h2>
                    <p class="text-[11px] text-muted">Hanya untuk klien dari referral.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="relation_id" class="label">Tautkan ke relasi</label>
                    <select id="relation_id" name="relation_id" x-model="relationId" @change="applyRelation($event)" class="select @error('relation_id') border-danger @enderror">
                        <option value="">Tanpa relasi</option>
                        @foreach ($relations as $relation)
                            <option value="{{ $relation->id }}" data-name="{{ $relation->full_name }}" @selected((string) old('relation_id', $client->relation_id) === (string) $relation->id)>
                                {{ $relation->relation_code }} · {{ $relation->full_name }}{{ $relation->company ? ' — '.$relation->company : '' }}
                            </option>
                        @endforeach
                    </select>
                    <x-field-error name="relation_id" />
                    <p class="help-text">Opsional. Pilih relasi agar perujuk dan penerima komisi terisi otomatis.</p>
                </div>
                <div>
                    <label for="referred_by" class="label">Direferensikan oleh</label>
                    <input id="referred_by" name="referred_by" type="text" x-ref="referredBy" value="{{ old('referred_by', $client->referred_by) }}" maxlength="120" class="input @error('referred_by') border-danger @enderror" placeholder="Nama perujuk">
                    <x-field-error name="referred_by" />
                </div>
                <div>
                    <label for="commission_eligible_to" class="label">Penerima komisi</label>
                    <input id="commission_eligible_to" name="commission_eligible_to" type="text" x-ref="commissionTo" value="{{ old('commission_eligible_to', $client->commission_eligible_to) }}" maxlength="120" class="input @error('commission_eligible_to') border-danger @enderror" placeholder="Nama penerima komisi">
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
                <div class="rounded-lg border border-line-soft bg-surface-muted p-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10.5px] font-semibold text-muted">Komisi dihitung</span>
                        <span class="text-[13px] font-bold tabular-nums text-ink" x-text="formatRupiah(commissionAmount)">Rp 0</span>
                    </div>
                    <p class="mt-1 text-[10px] leading-4 text-faint">Rate default 10% dari nilai proyek. Status komisi dapat diperbarui kapan saja.</p>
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

        <p class="flex items-start gap-1.5 px-1 text-[10px] leading-4 text-faint">
            <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
            Data komisi dan catatan internal tidak akan pernah ditampilkan pada tautan publik.
        </p>
    </div>
</div>
