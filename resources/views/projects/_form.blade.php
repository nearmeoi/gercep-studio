@php
    $isEdit = $project->exists;
    $conversionClient = $conversionClient ?? null;
    $selectedClient = old('client_id', $project->client_id);
@endphp

<div class="grid gap-4 xl:grid-cols-12">
    <div class="space-y-4 xl:col-span-8">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="folder" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Informasi proyek</h2>
                    <p class="text-[11px] text-muted">Ringkasan singkat yang juga tampil di halaman publik.</p>
                </div>
            </div>
            <div class="field-section grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="label">Nama proyek <span class="text-danger">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $project->name) }}" required maxlength="160" class="input @error('name') border-danger @enderror" placeholder="Contoh: Website Company Profile Kopi Nusa">
                    <x-field-error name="name" />
                </div>
                <div class="sm:col-span-2">
                    @if ($conversionClient)
                        <label class="label">Klien</label>
                        <div class="flex items-center gap-2.5 rounded-lg border border-line bg-surface-muted p-3">
                            <x-avatar :user="null" :name="$conversionClient->name" size="h-8 w-8" text="text-[10px]" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12.5px] font-semibold text-ink">{{ $conversionClient->name }}</p>
                                <p class="truncate text-[10.5px] text-muted">{{ $conversionClient->company ?: 'Tanpa perusahaan' }}</p>
                            </div>
                            <x-status-badge type="client" :status="$conversionClient->status" />
                        </div>
                        <p class="help-text">Proyek ini akan terhubung permanen dengan klien tersebut. Data referral klien otomatis terbaca di proyek.</p>
                    @else
                        <label for="client_id" class="label">Klien <span class="text-danger">*</span></label>
                        <select id="client_id" name="client_id" required class="select @error('client_id') border-danger @enderror">
                            <option value="">Pilih klien...</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected((int) $selectedClient === $client->id)>
                                    {{ $client->name }}{{ $client->company ? ' — '.$client->company : '' }}{{ $client->status === 'deal' ? ' (Deal)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error name="client_id" />
                        <p class="help-text">Hanya nama klien yang disimpan untuk kebutuhan internal. Nama klien tidak tampil di halaman publik.</p>
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <label for="manager_id" class="label">Project Manager</label>
                    <select id="manager_id" name="manager_id" class="select @error('manager_id') border-danger @enderror">
                        <option value="">Belum ditentukan</option>
                        @foreach (($managers ?? collect()) as $managerOption)
                            <option value="{{ $managerOption->id }}" @selected((int) old('manager_id', $project->manager_id) === $managerOption->id)>{{ $managerOption->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="manager_id" />
                    <p class="help-text">Project Manager dapat mengatur anggota tim dari tab Tim di halaman proyek.</p>
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="label">Deskripsi singkat</label>
                    <textarea id="description" name="description" rows="3" maxlength="5000" class="textarea @error('description') border-danger @enderror" placeholder="Apa yang sedang dibangun dan untuk siapa?">{{ old('description', $project->description) }}</textarea>
                    <x-field-error name="description" />
                </div>
                <div class="sm:col-span-2">
                    <label for="goal" class="label">Tujuan proyek</label>
                    <textarea id="goal" name="goal" rows="3" maxlength="10000" class="textarea @error('goal') border-danger @enderror" placeholder="Hasil yang ingin dicapai...">{{ old('goal', $project->goal) }}</textarea>
                    <x-field-error name="goal" />
                </div>
                <div>
                    <label for="in_scope" class="label">Termasuk lingkup</label>
                    <textarea id="in_scope" name="in_scope" rows="5" maxlength="10000" class="textarea @error('in_scope') border-danger @enderror" placeholder="Fitur / pekerjaan yang termasuk...">{{ old('in_scope', $project->in_scope) }}</textarea>
                    <x-field-error name="in_scope" />
                </div>
                <div>
                    <label for="out_of_scope" class="label flex items-center gap-1.5">
                        Di luar lingkup
                        <span class="badge badge-gray"><x-icon name="lock" class="h-2.5 w-2.5" />Internal</span>
                    </label>
                    <textarea id="out_of_scope" name="out_of_scope" rows="5" maxlength="10000" class="textarea @error('out_of_scope') border-danger @enderror" placeholder="Hal yang tidak termasuk...">{{ old('out_of_scope', $project->out_of_scope) }}</textarea>
                    <x-field-error name="out_of_scope" />
                    <p class="help-text">Tidak pernah ditampilkan di tautan publik.</p>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="calendar" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Jadwal &amp; status</h2>
                    <p class="text-[11px] text-muted">Timeline proyek dan posisi saat ini.</p>
                </div>
            </div>
            <div class="field-section grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="start_date" class="label">Tanggal mulai</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}" class="input @error('start_date') border-danger @enderror">
                    <x-field-error name="start_date" />
                </div>
                <div>
                    <label for="deadline" class="label">Deadline</label>
                    <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $project->deadline?->format('Y-m-d')) }}" class="input @error('deadline') border-danger @enderror">
                    <x-field-error name="deadline" />
                </div>
                <div>
                    <label for="status" class="label">Status <span class="text-danger">*</span></label>
                    <select id="status" name="status" required class="select @error('status') border-danger @enderror">
                        @foreach (\App\Models\Project::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $project->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="status" />
                </div>
            </div>
        </section>
    </div>

    <div class="space-y-4 xl:col-span-4">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="globe" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Halaman publik</h2>
                    <p class="text-[11px] text-muted">Read-only, tanpa login.</p>
                </div>
            </div>
            <div class="space-y-3 px-5 py-4">
                <p class="text-[11.5px] leading-5 text-muted">
                    Setelah proyek dibuat, aktifkan tautan publik dari halaman proyek. Klien hanya melihat progres, milestone, daftar tugas, dan laporan mingguan.
                </p>
                <ul class="space-y-1.5 text-[10.5px] text-muted">
                    <li class="flex items-center gap-1.5"><x-icon name="check" class="h-3 w-3 text-success" /> Nama &amp; deskripsi proyek</li>
                    <li class="flex items-center gap-1.5"><x-icon name="check" class="h-3 w-3 text-success" /> Tujuan, progres, timeline</li>
                    <li class="flex items-center gap-1.5"><x-icon name="x" class="h-3 w-3 text-danger" /> Harga, komisi, catatan internal</li>
                    <li class="flex items-center gap-1.5"><x-icon name="x" class="h-3 w-3 text-danger" /> Data klien &amp; kontak staf</li>
                </ul>
            </div>
        </section>

        @if ($isEdit)
            <p class="px-1 text-[10px] leading-4 text-faint">Progres dihitung otomatis dari status tugas.</p>
        @endif
    </div>
</div>
