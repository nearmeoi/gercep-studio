@php
    $isEdit = $task->exists;
    $selectedPhase = old('phase', $task->phase);
    $selectedAssignee = old('assignee_id', $task->assignee_id);
@endphp

<div class="grid gap-4 xl:grid-cols-12">
    <div class="space-y-4 xl:col-span-8">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600">
                    <x-icon name="list-checks" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Detail tugas</h2>
                    <p class="text-[11px] text-muted">Tugas akan muncul pada fase yang dipilih.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="title" class="label">Judul tugas <span class="text-danger">*</span></label>
                    <input id="title" name="title" type="text" value="{{ old('title', $task->title) }}" required maxlength="180" class="input @error('title') border-danger @enderror" placeholder="Contoh: Membuat wireframe halaman beranda">
                    <x-field-error name="title" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phase" class="label">Fase <span class="text-danger">*</span></label>
                        <select id="phase" name="phase" required class="select @error('phase') border-danger @enderror">
                            @foreach (\App\Models\Project::PHASES as $key => $label)
                                <option value="{{ $key }}" @selected($selectedPhase === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="phase" />
                    </div>
                    <div>
                        <label for="due_date" class="label">Target selesai</label>
                        <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}" class="input @error('due_date') border-danger @enderror">
                        <x-field-error name="due_date" />
                    </div>
                </div>
                <div class="rounded-lg border border-line-soft bg-[#FAFBFC] p-3.5">
                    <p class="text-[10.5px] font-semibold text-subtle">Progres otomatis</p>
                    <p class="mt-1 text-[10.5px] leading-5 text-muted">Persentase proyek dihitung dari jumlah tugas berstatus Done dibagi total tugas. Menandai tugas ini sebagai Done langsung memperbarui progres proyek dan laporan mingguan.</p>
                </div>
            </div>
        </section>

        @if ($isEdit)
            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Riwayat</h2>
                </div>
                <dl class="grid gap-3 px-5 py-4 text-[11.5px] sm:grid-cols-3">
                    <div>
                        <dt class="text-faint">Dibuat</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $task->created_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-faint">Diselesaikan</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $task->completed_at?->translatedFormat('d M Y, H:i') ?? 'Belum selesai' }}</dd>
                    </div>
                    <div>
                        <dt class="text-faint">Terakhir diubah</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $task->updated_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                </dl>
            </section>
        @endif
    </div>

    <div class="space-y-4 xl:col-span-4">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]">
                    <x-icon name="user" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Penugasan</h2>
                    <p class="text-[11px] text-muted">PIC dan status pekerjaan.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="assignee_id" class="label">PIC / penanggung jawab</label>
                    <select id="assignee_id" name="assignee_id" class="select @error('assignee_id') border-danger @enderror">
                        <option value="">Belum ditentukan</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((int) $selectedAssignee === $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="assignee_id" />
                </div>
                <div>
                    <label for="status" class="label">Status <span class="text-danger">*</span></label>
                    <select id="status" name="status" required class="select @error('status') border-danger @enderror">
                        @foreach (\App\Models\Task::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $task->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="status" />
                </div>
                <div>
                    <label for="sort_order" class="label">Urutan tampil</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $task->sort_order) }}" class="input @error('sort_order') border-danger @enderror" placeholder="Otomatis">
                    <x-field-error name="sort_order" />
                    <p class="help-text">Kosongkan untuk menempatkan di urutan terakhir.</p>
                </div>
            </div>
        </section>

        <section class="card p-4">
            <button type="submit" class="btn-primary w-full justify-center">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Simpan perubahan' : 'Tambah tugas' }}
            </button>
            <a href="{{ route('projects.show', $project) }}#fase-{{ $selectedPhase }}" class="btn-secondary mt-2 w-full justify-center">Batal</a>
            @if ($isEdit && auth()->user()->isDirector())
                <div class="mt-4 border-t border-line-soft pt-3">
                    <x-confirm-form
                        :action="route('tasks.destroy', $task)"
                        title="Hapus tugas ini?"
                        description="Tugas akan dihapus permanen dan progres proyek dihitung ulang."
                        label="Hapus tugas"
                        class="btn-danger-soft w-full justify-center"
                        icon="trash"
                    />
                </div>
            @endif
        </section>
    </div>
</div>
