@props(['name', 'label', 'type' => 'text', 'value' => ''])
<label class="block font-medium">
    {{ $label }}
    <input class="field" name="{{ $name }}" type="{{ $type }}" required
        @if($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" @enderror {{ $attributes }}>
</label>
