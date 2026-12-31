<div>
    <label for="holder_id" class="label">Dipegang oleh</label>
    <select id="holder_id" name="holder_id" class="select">
        <option value="">Di kantor</option>
        @foreach ($users as $user)
            <option value="{{ $user->id }}" @selected((int) old('holder_id', $asset->holder_id) === $user->id)>{{ $user->name }}</option>
        @endforeach
    </select>
    <x-field-error name="holder_id" />
</div>
<div>
    <label for="condition" class="label">Kondisi</label>
    <select id="condition" name="condition" class="select">
        @foreach (\App\Models\Asset::CONDITIONS as $key => $label)
            <option value="{{ $key }}" @selected(old('condition', $asset->condition) === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <x-field-error name="condition" />
</div>
