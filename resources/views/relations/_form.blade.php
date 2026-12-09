@php
    $isEdit = $relation->exists;
@endphp

<div class="grid gap-4 xl:grid-cols-12">
    <div class="space-y-4 xl:col-span-8">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="user" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Informasi relasi</h2>
                    <p class="text-[11px] text-muted">Identitas dan kanal kontak yang bisa dihubungi.</p>
                </div>
            </div>
            <div class="field-section grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="full_name" class="label">Nama lengkap <span class="text-danger">*</span></label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $relation->full_name) }}" required maxlength="160" class="input @error('full_name') border-danger @enderror" placeholder="Nama lengkap kontak">
                    <x-field-error name="full_name" />
                </div>
                <div>
                    <label for="nickname" class="label">Nama panggilan</label>
                    <input id="nickname" name="nickname" type="text" value="{{ old('nickname', $relation->nickname) }}" maxlength="100" class="input @error('nickname') border-danger @enderror" placeholder="Contoh: Pak Rama">
                    <x-field-error name="nickname" />
                </div>
                <div>
                    <label for="company" class="label">Perusahaan</label>
                    <input id="company" name="company" type="text" value="{{ old('company', $relation->company) }}" maxlength="160" class="input @error('company') border-danger @enderror" placeholder="Nama perusahaan / brand">
                    <x-field-error name="company" />
                </div>
                <div>
                    <label for="position" class="label">Jabatan</label>
                    <input id="position" name="position" type="text" value="{{ old('position', $relation->position) }}" maxlength="160" class="input @error('position') border-danger @enderror" placeholder="Contoh: Head of Marketing">
                    <x-field-error name="position" />
                </div>
                <div>
                    <label for="industry_expertise" class="label">Industri / keahlian</label>
                    <input id="industry_expertise" name="industry_expertise" type="text" value="{{ old('industry_expertise', $relation->industry_expertise) }}" maxlength="160" class="input @error('industry_expertise') border-danger @enderror" placeholder="Contoh: Manufaktur, F&B, teknologi">
                    <x-field-error name="industry_expertise" />
                </div>
                <div>
                    <label for="whatsapp_number" class="label">Nomor WhatsApp</label>
                    <input id="whatsapp_number" name="whatsapp_number" type="text" value="{{ old('whatsapp_number', $relation->whatsapp_number) }}" maxlength="30" class="input @error('whatsapp_number') border-danger @enderror" placeholder="+62 812-3456-7890">
                    <x-field-error name="whatsapp_number" />
                    <p class="help-text">Nomor dinormalisasi otomatis ke format 62.</p>
                </div>
                <div>
                    <label for="email_linkedin" class="label">Email / LinkedIn</label>
                    <input id="email_linkedin" name="email_linkedin" type="text" value="{{ old('email_linkedin', $relation->email_linkedin) }}" maxlength="160" class="input @error('email_linkedin') border-danger @enderror" placeholder="nama@perusahaan.com atau LinkedIn">
                    <x-field-error name="email_linkedin" />
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="layers" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Konteks jaringan</h2>
                    <p class="text-[11px] text-muted">Dari mana kamu mengenal kontak ini dan potensinya.</p>
                </div>
            </div>
            <div class="field-section grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="introduction_source" class="label">Sumber kenal <span class="text-danger">*</span></label>
                    <select id="introduction_source" name="introduction_source" required class="select @error('introduction_source') border-danger @enderror">
                        @foreach (\App\Models\Relation::INTRODUCTION_SOURCES as $option)
                            <option value="{{ $option }}" @selected(old('introduction_source', $relation->introduction_source) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="introduction_source" />
                </div>
                <div>
                    <label for="relation_category" class="label">Kategori relasi <span class="text-danger">*</span></label>
                    <select id="relation_category" name="relation_category" required class="select @error('relation_category') border-danger @enderror">
                        @foreach (\App\Models\Relation::CATEGORIES as $option)
                            <option value="{{ $option }}" @selected(old('relation_category', $relation->relation_category) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="relation_category" />
                </div>
                <div>
                    <label for="closeness_level" class="label">Tingkat kedekatan <span class="text-danger">*</span></label>
                    <select id="closeness_level" name="closeness_level" required class="select @error('closeness_level') border-danger @enderror">
                        @foreach (\App\Models\Relation::CLOSENESS_LEVELS as $option)
                            <option value="{{ $option }}" @selected(old('closeness_level', $relation->closeness_level) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="closeness_level" />
                </div>
                <div>
                    <label for="followup_status" class="label">Status follow-up <span class="text-danger">*</span></label>
                    <select id="followup_status" name="followup_status" required class="select @error('followup_status') border-danger @enderror">
                        @foreach (\App\Models\Relation::FOLLOWUP_STATUSES as $option)
                            <option value="{{ $option }}" @selected(old('followup_status', $relation->followup_status) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="followup_status" />
                </div>
                <div class="sm:col-span-2">
                    <label for="identified_needs" class="label">Kebutuhan teridentifikasi</label>
                    <textarea id="identified_needs" name="identified_needs" rows="4" maxlength="5000" class="textarea @error('identified_needs') border-danger @enderror" placeholder="Apa yang sedang dibutuhkan kontak ini? Peluang apa yang bisa dibantu?">{{ old('identified_needs', $relation->identified_needs) }}</textarea>
                    <x-field-error name="identified_needs" />
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="file-text" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Catatan personal</h2>
                    <p class="text-[11px] text-muted">Konteks kecil yang membuat follow-up terasa personal.</p>
                </div>
            </div>
            <div class="field-section">
                <textarea id="personal_notes" name="personal_notes" rows="5" maxlength="5000" class="textarea @error('personal_notes') border-danger @enderror" placeholder="Hobi, kesukaan, topik obrolan terakhir, atau hal yang perlu diingat...">{{ old('personal_notes', $relation->personal_notes) }}</textarea>
                <x-field-error name="personal_notes" />
                <p class="help-text">Catatan ini hanya dapat dilihat oleh tim internal yang sudah login.</p>
            </div>
        </section>
    </div>

    <div class="space-y-4 xl:col-span-4">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <x-icon name="bell" class="h-4 w-4 shrink-0 text-faint" />
                <div>
                    <h2 class="card-title">Jadwal hubungan</h2>
                    <p class="text-[11px] text-muted">Kapan terakhir menyapa dan kapan berikutnya.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="last_interaction_date" class="label">Interaksi terakhir</label>
                    <input id="last_interaction_date" name="last_interaction_date" type="date" value="{{ old('last_interaction_date', $relation->last_interaction_date?->format('Y-m-d')) }}" class="input @error('last_interaction_date') border-danger @enderror">
                    <x-field-error name="last_interaction_date" />
                </div>
                <div>
                    <label for="last_interaction_type" class="label">Bentuk interaksi</label>
                    <input id="last_interaction_type" name="last_interaction_type" type="text" list="interaction-types" value="{{ old('last_interaction_type', $relation->last_interaction_type) }}" maxlength="100" class="input @error('last_interaction_type') border-danger @enderror" placeholder="Contoh: Kopi darat">
                    <datalist id="interaction-types">
                        @foreach (\App\Models\InteractionLog::TYPES as $type)
                            <option value="{{ $type }}"></option>
                        @endforeach
                    </datalist>
                    <x-field-error name="last_interaction_type" />
                </div>
                <div>
                    <label for="next_followup_date" class="label">Follow-up berikutnya</label>
                    <input id="next_followup_date" name="next_followup_date" type="date" value="{{ old('next_followup_date', $relation->next_followup_date?->format('Y-m-d')) }}" class="input @error('next_followup_date') border-danger @enderror">
                    <x-field-error name="next_followup_date" />
                    <p class="help-text">Tanggal ini muncul di pengingat dashboard saat sudah lewat.</p>
                </div>
                <div class="rounded-lg border border-line-soft bg-surface-muted p-3">
                    <p class="flex items-start gap-1.5 text-[10px] leading-4 text-faint">
                        <x-icon name="shield" class="mt-px h-3 w-3 shrink-0" />
                        Data relasi bersifat internal. Gunakan tombol Sapa via WhatsApp untuk membuka percakapan dengan pesan yang sopan.
                    </p>
                </div>
            </div>
        </section>

        @if ($isEdit)
            <section class="card p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-ink">Kode relasi</p>
                        <p class="mt-0.5 text-[10px] text-muted">Dibuat otomatis saat relasi disimpan.</p>
                    </div>
                    <span class="badge badge-gray">{{ $relation->relation_code }}</span>
                </div>
            </section>
        @endif
    </div>
</div>
