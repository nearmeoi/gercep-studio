@php $isEdit = $relation->exists; @endphp

<div class="card space-y-5 p-5 sm:p-6">
    <div>
        <label for="full_name" class="label">Nama</label>
        <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $relation->full_name) }}" required maxlength="160" @unless ($isEdit) autofocus @endunless class="input">
        <x-field-error name="full_name" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="whatsapp_number" class="label">WhatsApp</label>
            <input id="whatsapp_number" name="whatsapp_number" type="tel" value="{{ old('whatsapp_number', $relation->whatsapp_number) }}" maxlength="30" class="input" placeholder="0812 3456 7890">
            <x-field-error name="whatsapp_number" />
        </div>
        <div>
            <label for="company" class="label">Perusahaan (opsional)</label>
            <input id="company" name="company" type="text" value="{{ old('company', $relation->company) }}" maxlength="160" class="input">
            <x-field-error name="company" />
        </div>
    </div>

    <fieldset>
        <legend class="label">Potensinya sebagai apa?</legend>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Models\Relation::CATEGORY_LABELS as $value => $text)
                <label class="choice"><input type="radio" name="relation_category" value="{{ $value }}" class="sr-only" @checked(old('relation_category', $relation->relation_category) === $value)>{{ $text }}</label>
            @endforeach
        </div>
        <p class="help-text">Konektor adalah orang yang bisa mengenalkan kita ke klien lain.</p>
        <x-field-error name="relation_category" />
    </fieldset>

    <div>
        <label for="identified_needs" class="label">Kebutuhan atau peluangnya (opsional)</label>
        <textarea id="identified_needs" name="identified_needs" rows="2" maxlength="5000" class="textarea min-h-[72px]">{{ old('identified_needs', $relation->identified_needs) }}</textarea>
        <x-field-error name="identified_needs" />
    </div>

    <x-next-date name="next_followup_date" label="Ingatkan untuk menyapa" :days="[7 => '1 minggu', 30 => '1 bulan', 90 => '3 bulan']" :value="$isEdit ? $relation->next_followup_date?->format('Y-m-d') : today()->addDays(30)->format('Y-m-d')" />

    <div x-data="{ more: {{ $isEdit || $errors->hasAny(['nickname', 'position', 'industry_expertise', 'email_linkedin', 'introduction_source', 'closeness_level', 'personal_notes']) ? 'true' : 'false' }} }" class="border-t border-line-soft pt-4">
        <button type="button" class="flex items-center gap-1.5 text-[13.5px] font-semibold text-brand-600" @click="more = !more" :aria-expanded="more">
            <x-icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="more ? 'rotate-180' : ''" />Detail lain (opsional)
        </button>
        <div x-show="more" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach (['nickname' => ['Nama panggilan', 100], 'position' => ['Jabatan', 160], 'industry_expertise' => ['Industri / keahlian', 160], 'email_linkedin' => ['Email / LinkedIn', 160]] as $field => [$label, $max])
                <div>
                    <label for="{{ $field }}" class="label">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field, $relation->$field) }}" maxlength="{{ $max }}" class="input">
                    <x-field-error :name="$field" />
                </div>
            @endforeach
            @foreach (['introduction_source' => ['Kenal dari', \App\Models\Relation::INTRODUCTION_SOURCES], 'closeness_level' => ['Kedekatan', \App\Models\Relation::CLOSENESS_LEVELS]] as $field => [$label, $options])
                <div>
                    <label for="{{ $field }}" class="label">{{ $label }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" class="select">
                        @foreach ($options as $option)<option value="{{ $option }}" @selected(old($field, $relation->$field) === $option)>{{ $option }}</option>@endforeach
                    </select>
                    <x-field-error :name="$field" />
                </div>
            @endforeach
            <div class="sm:col-span-2">
                <label for="personal_notes" class="label">Catatan pribadi</label>
                <textarea id="personal_notes" name="personal_notes" rows="3" maxlength="5000" class="textarea" placeholder="Hobi, topik obrolan, atau hal kecil yang membuat sapaan terasa personal">{{ old('personal_notes', $relation->personal_notes) }}</textarea>
                <x-field-error name="personal_notes" />
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
        <a href="{{ $isEdit ? route('relations.show', $relation) : route('relations.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
    </div>
</div>
