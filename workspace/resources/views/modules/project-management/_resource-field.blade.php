@php($fieldType = $type ?? 'text')
@php($requiredField = $required ?? false)
@php($fieldId = 'pm-field-'.$name)
@php($fieldValue = old($name, $value ?? ''))
@php($fieldValue = $fieldValue instanceof \DateTimeInterface ? $fieldValue->format($fieldType === 'date' ? 'Y-m-d' : \DateTimeInterface::ATOM) : $fieldValue)
<div class="{{ $class ?? 'col-md-6' }}">
    <div class="workspace-floating-field">
        @if($fieldType === 'color')
            <div class="workspace-color-picker" data-workspace-color-picker>
                <div class="workspace-color-control">
                    <button type="button" class="workspace-color-swatch-button" data-workspace-color-toggle aria-label="Buka pilihan warna" aria-expanded="false"><span data-workspace-color-swatch style="background-color: {{ $fieldValue ?: '#0d6efd' }}"></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button>
                    <input id="{{ $fieldId }}" type="text" name="{{ $name }}" value="{{ $fieldValue }}" class="form-control workspace-color-hex @error($name) is-invalid @enderror" data-workspace-color-value maxlength="7" pattern="^#[0-9a-fA-F]{6}$" autocomplete="off" spellcheck="false" aria-label="Kode warna HEX">
                </div>
                <div class="workspace-color-popover" data-workspace-color-popover role="dialog" aria-label="Pilih warna" aria-modal="false" hidden>
                    <div class="workspace-color-popover-title">Pilih warna</div>
                    <div class="workspace-color-options" role="group" aria-label="Warna yang tersedia">
                        @foreach(['#0d6efd', '#2563eb', '#4f46e5', '#7c3aed', '#9333ea', '#c026d3', '#db2777', '#e11d48', '#dc2626', '#ea580c', '#d97706', '#ca8a04', '#65a30d', '#16a34a', '#059669', '#0d9488', '#0891b2', '#0284c7', '#475569', '#334155', '#1f2937', '#111827', '#64748b', '#94a3b8'] as $colorOption)
                            <button type="button" class="workspace-color-option" data-workspace-color-option="{{ $colorOption }}" style="--workspace-color-option: {{ $colorOption }}" aria-label="Pilih warna {{ $colorOption }}" title="{{ $colorOption }}"></button>
                        @endforeach
                    </div>
                    <p class="workspace-color-help mb-0">Pilih swatch atau masukkan kode HEX pada field.</p>
                </div>
            </div>
        @elseif($fieldType === 'textarea')
            <textarea id="{{ $fieldId }}" name="{{ $name }}" class="form-control @error($name) is-invalid @enderror" rows="{{ $rows ?? 4 }}" @if($requiredField) required @endif @if(isset($maxlength)) maxlength="{{ $maxlength }}" @endif>{{ $fieldValue }}</textarea>
        @else
            <input id="{{ $fieldId }}" type="{{ $fieldType }}" name="{{ $name }}" value="{{ $fieldValue }}" class="form-control @error($name) is-invalid @enderror" @if($requiredField) required @endif @if(isset($maxlength)) maxlength="{{ $maxlength }}" @endif @if(isset($min)) min="{{ $min }}" @endif @if(isset($max)) max="{{ $max }}" @endif>
        @endif
        <label for="{{ $fieldId }}" class="form-label">{{ $label }}{{ $requiredField ? ' *' : '' }}</label>
    </div>
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
