@props(['name', 'label', 'hint' => null, 'wide' => false])
<label @class(['field', 'wide' => $wide])>
    <span>{{ $label }}</span>
    {{ $slot }}
    @if($hint)<small>{{ $hint }}</small>@endif
    @error($name)<small class="field-error">{{ $message }}</small>@enderror
</label>
