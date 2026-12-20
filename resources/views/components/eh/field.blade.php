{{-- Form field in the EnergyHost .field style: label, input (or select/textarea via type), hint, validation error. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => [], 'id' => null, 'bag' => 'default'])
@php
    $id ??= 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $key = str_replace(['[]', '[', ']'], ['', '.', ''], $name); // plan_domain[abc] -> plan_domain.abc for errors and old input
    $error = $errors->getBag($bag)->first($key);
    $val = old($key, $value);
@endphp
<div class="field" {{ $attributes->only(['style', 'data-for-country', 'hidden']) }}>
  <label for="{{ $id }}">{{ $label }}</label>
  @if ($type === 'select')
    <select id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-err" @endif {{ $attributes->except(['style', 'data-for-country', 'hidden']) }}>
      @foreach ($options as $k => $v)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $v }}</option>@endforeach
    </select>
  @elseif ($type === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" rows="6" @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-err" @endif {{ $attributes->except(['style', 'data-for-country', 'hidden']) }}>{{ $val }}</textarea>
  @else
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ $val }}" @endif @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-err" @endif {{ $attributes->except(['style', 'data-for-country', 'hidden']) }}>
  @endif
  @if ($hint)<small>{{ $hint }}</small>@endif
  @if ($error)<span class="err" id="{{ $id }}-err">{{ $error }}</span>@endif
</div>
