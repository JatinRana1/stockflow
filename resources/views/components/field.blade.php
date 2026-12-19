@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => true])
<label class="block font-medium">
    {{ $label }}
    <input class="field" name="{{ $name }}" type="{{ $type }}" @required($required)
        @if($type !== 'password') value="{{ is_scalar(old($name, $value)) ? old($name, $value) : $value }}" @endif
        @error($name) aria-invalid="true" @enderror {{ $attributes }}>
</label>
