@php
    $isEdit = $user->exists;
@endphp

<div class="grid gap-4 xl:grid-cols-12">
    <div class="space-y-4 xl:col-span-8">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600">
                    <x-icon name="user" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Identitas akun</h2>
                    <p class="text-[11px] text-muted">Data dasar untuk login dan profil tim.</p>
                </div>
            </div>
            <div class="field-section grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="employee_code" class="label">Kode karyawan <span class="text-danger">*</span></label>
                    <input id="employee_code" name="employee_code" type="text" value="{{ old('employee_code', $user->employee_code) }}" required maxlength="20" class="input font-mono uppercase @error('employee_code') border-danger @enderror" placeholder="KRY-001">
                    <x-field-error name="employee_code" />
                    <p class="help-text">Dipakai untuk login. Format: huruf 2–6 + tanda hubung + 3 digit.</p>
                </div>
                <div>
                    <label for="name" class="label">Nama lengkap <span class="text-danger">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="120" class="input @error('name') border-danger @enderror" placeholder="Nama karyawan">
                    <x-field-error name="name" />
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="label">Email <span class="text-danger">*</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="160" class="input @error('email') border-danger @enderror" placeholder="nama@gercep.id">
                    <x-field-error name="email" />
                    <p class="help-text">Digunakan untuk mencocokkan akun saat login Google. Bukan untuk login utama.</p>
                </div>
            </div>
        </section>

        @unless ($isEdit)
            <section class="card">
                <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-warning-soft text-[#7F5F01]">
                        <x-icon name="key" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="card-title">Password awal</h2>
                        <p class="text-[11px] text-muted">Sampaikan password ini secara aman kepada pengguna.</p>
                    </div>
                </div>
                <div class="field-section grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">Password <span class="text-danger">*</span></label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input @error('password') border-danger @enderror" placeholder="Minimal 8 karakter">
                        <x-field-error name="password" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Konfirmasi password <span class="text-danger">*</span></label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="input" placeholder="Ulangi password">
                    </div>
                </div>
            </section>
        @endunless
    </div>

    <div class="space-y-4 xl:col-span-4">
        <section class="card">
            <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]">
                    <x-icon name="shield" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="card-title">Akses</h2>
                    <p class="text-[11px] text-muted">Role dan status akun.</p>
                </div>
            </div>
            <div class="field-section space-y-4">
                <div>
                    <label for="role" class="label">Role <span class="text-danger">*</span></label>
                    <select id="role" name="role" required class="select @error('role') border-danger @enderror">
                        @foreach (\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="role" />
                    <p class="help-text">Direktur/Admin dapat mengelola pengguna dan menghapus data.</p>
                </div>
                <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line p-3 transition hover:bg-[#FAFBFC]">
                    <input type="checkbox" name="is_active" value="1" class="mt-0.5 h-4 w-4 rounded border-[#C1C7D0] text-brand-500 focus:ring-brand-300" @checked(old('is_active', $user->is_active))>
                    <span>
                        <span class="block text-[12px] font-semibold text-ink">Akun aktif</span>
                        <span class="mt-0.5 block text-[10.5px] leading-4 text-muted">Jika dimatikan, pengguna tidak dapat login dengan kode karyawan maupun Google.</span>
                    </span>
                </label>
                @if ($isEdit && $user->id === auth()->id())
                    <p class="flex items-start gap-1.5 rounded-lg bg-warning-soft p-2.5 text-[10px] leading-4 text-[#7F5F01]">
                        <x-icon name="alert-circle" class="mt-px h-3 w-3 shrink-0" />
                        Anda tidak dapat menonaktifkan akun sendiri atau menurunkan role sendiri.
                    </p>
                @endif
            </div>
        </section>

        <section class="card p-4">
            <button type="submit" class="btn-primary w-full justify-center">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Simpan perubahan' : 'Buat akun' }}
            </button>
            <a href="{{ route('users.index') }}" class="btn-secondary mt-2 w-full justify-center">Batal</a>
        </section>
    </div>
</div>
