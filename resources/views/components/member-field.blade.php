{{-- 会員フォーム共通。パスワードには初期値も送信前の入力値も出力しない。 --}}
@props([
    'name', 'label', 'type' => 'text', 'value' => null, 'options' => null,
    'hint' => null, 'describedBy' => null, 'optional' => false,
])
@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $description = implode(' ', array_filter([$describedBy, $hint ? "$id-hint" : null, $error ? "$id-error" : null]));
    $control = $attributes->merge([
        'id' => $id,
        'name' => $name,
        'class' => 'form-control',
        'required' => !$optional,
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => $description ?: null,
    ]);
@endphp
<div class="form-group">
    <label id="{{ $id }}-label" for="{{ $id }}" class="form-label">{{ $label }}</label>
    @if ($type === 'password')
        <div class="password-field">
            <input type="password" {{ $control }}>
            <button type="button" class="password-toggle" aria-controls="{{ $id }}" id="show-{{ $id }}"
                    aria-labelledby="{{ $id }}-label show-{{ $id }}" hidden>表示</button>
        </div>
    @elseif ($type === 'textarea')
        <textarea {{ $control }}>{{ old($name, $value) }}</textarea>
    @elseif ($options !== null)
        @php($selected = (string) old($name, $value))
        <select {{ $control }}>
            <option value="">{{ $label }}を選択</option>
            @foreach ($options as $key => $option)
                <option value="{{ $key }}" {{ $selected === (string) $key ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" {{ $control }} value="{{ old($name, $value) }}">
    @endif
    @if ($hint)
        <small id="{{ $id }}-hint" class="form-hint">{{ $hint }}</small>
    @endif
    @if ($error)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
