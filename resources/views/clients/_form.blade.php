@php $isEdit = $client->exists; @endphp

<div class="card space-y-5 p-5 sm:p-6" x-data="{ source: @js(old('source', $client->source ?? 'direct')), relation: @js((string) old('relation_id', $client->relation_id)) }">
    <div>
        <label for="name" class="label">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name', $client->name) }}" required maxlength="120" @unless ($isEdit) autofocus @endunless class="input" placeholder="Nama orang yang dihubungi">
        <x-field-error name="name" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="whatsapp" class="label">WhatsApp</label>
            <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $client->whatsapp) }}" maxlength="30" class="input" placeholder="0812 3456 7890">
            <x-field-error name="whatsapp" />
        </div>
        <div>
            <label for="company" class="label">Perusahaan (opsional)</label>
            <input id="company" name="company" type="text" value="{{ old('company', $client->company) }}" maxlength="160" class="input">
            <x-field-error name="company" />
        </div>
    </div>

    @unless ($isEdit)
        <div>
            <label for="prospect_title" class="label">Butuh dibuatkan apa? (opsional)</label>
            <input id="prospect_title" name="prospect_title" type="text" value="{{ old('prospect_title') }}" maxlength="160" class="input" placeholder="Contoh: Website toko">
            <p class="help-text">Menjadi calon proyek. Kalau lebih dari satu, sisanya bisa ditambah nanti.</p>
            <x-field-error name="prospect_title" />
        </div>
    @endunless

    <x-interest-picker :value="$client->interest" />

    <fieldset>
        <legend class="label">Datang dari mana?</legend>
        <div class="flex flex-wrap gap-2">
            @foreach (['direct' => 'Datang sendiri', 'referral' => 'Dikenalkan seseorang'] as $key => $text)
                <label class="choice"><input type="radio" name="source" value="{{ $key }}" class="sr-only" x-model="source" @checked(old('source', $client->source ?? 'direct') === $key)>{{ $text }}</label>
            @endforeach
        </div>
        <x-field-error name="source" />
        <div x-show="source === 'referral'" x-cloak class="mt-3 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="relation_id" class="label">Siapa yang mengenalkan?</label>
                <select id="relation_id" name="relation_id" x-model="relation" class="select" :disabled="source !== 'referral'" @change="$refs.referrer.value = ''; $refs.receiver.value = ''">
                    <option value="">Belum ada di relasi</option>
                    @foreach ($relations as $relation)
                        <option value="{{ $relation->id }}" @selected((string) old('relation_id', $client->relation_id) === (string) $relation->id)>{{ $relation->full_name }}{{ $relation->company ? ' — '.$relation->company : '' }}</option>
                    @endforeach
                </select>
                <x-field-error name="relation_id" />
            </div>
            <div x-show="relation === ''">
                <label for="referred_by" class="label">Namanya</label>
                <input id="referred_by" name="referred_by" type="text" x-ref="referrer" value="{{ old('referred_by', $client->referred_by) }}" maxlength="120" class="input">
                <x-field-error name="referred_by" />
            </div>
        </div>
    </fieldset>

    <label class="flex cursor-pointer items-start gap-3 text-[14px] text-ink">
        <input type="hidden" name="helped_before" value="0">
        <input type="checkbox" name="helped_before" value="1" class="mt-0.5 h-5 w-5 rounded-md border-line-strong text-brand-500 focus:ring-brand-300" @checked(old('helped_before', $client->helped_before))>
        <span>Dulu sudah pernah kita bantu<span class="block text-[13px] text-muted">Untuk klien lama yang proyeknya tidak tercatat di sini.</span></span>
    </label>

    <div x-data="{ more: {{ $errors->hasAny(['email', 'address', 'needs_notes', 'next_follow_up_date', 'commission_rate', 'commission_eligible_to']) || $isEdit ? 'true' : 'false' }} }" class="border-t border-line-soft pt-4">
        <button type="button" class="flex items-center gap-1.5 text-[13.5px] font-semibold text-brand-600" @click="more = !more" :aria-expanded="more">
            <x-icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="more ? 'rotate-180' : ''" />Detail lain (opsional)
        </button>
        <div x-show="more" x-cloak class="mt-4 space-y-4">
            <div>
                <label for="needs_notes" class="label">Catatan</label>
                <textarea id="needs_notes" name="needs_notes" rows="4" maxlength="5000" class="textarea" placeholder="Kebutuhan, preferensi, atau hal lain yang perlu diingat tim">{{ old('needs_notes', $client->needs_notes) }}</textarea>
                <x-field-error name="needs_notes" />
            </div>
            <div>
                <label for="address" class="label">Alamat, tampil di kontrak</label>
                <input id="address" name="address" type="text" value="{{ old('address', $client->address) }}" maxlength="500" class="input">
                <x-field-error name="address" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $client->email) }}" maxlength="160" class="input">
                    <x-field-error name="email" />
                </div>
                <div x-show="source === 'referral'" x-cloak>
                    <label for="commission_rate" class="label">Komisi pengenal (%)</label>
                    <input id="commission_rate" name="commission_rate" type="number" min="0" max="100" step="0.5" value="{{ old('commission_rate', $client->commission_rate ?? 10) }}" class="input tabular-nums">
                    <x-field-error name="commission_rate" />
                </div>
                <div x-show="source === 'referral'" x-cloak class="sm:col-span-2">
                    <label for="commission_eligible_to" class="label">Komisi dibayar ke</label>
                    <input id="commission_eligible_to" name="commission_eligible_to" type="text" x-ref="receiver" value="{{ old('commission_eligible_to', $client->commission_eligible_to) }}" maxlength="120" class="input" placeholder="Kosongkan bila sama dengan yang mengenalkan">
                    <x-field-error name="commission_eligible_to" />
                </div>
            </div>
            <x-next-date name="next_follow_up_date" label="Ingatkan untuk menghubungi" :value="$client->next_follow_up_date?->format('Y-m-d')" />
        </div>
    </div>

    <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
        <a href="{{ $isEdit ? route('clients.show', $client) : route('clients.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
    </div>
</div>
