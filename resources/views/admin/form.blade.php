@extends('layouts.admin')

@section('title', $title . ' | Admin')

@section('admin-content')
    <div class="toolbar">
        <div>
            <span class="eyebrow">{{ $record ? 'Update record' : 'New record' }}</span>
            <h1 style="color:var(--primary);margin:14px 0 0;">{{ $title }}</h1>
            <p class="muted" style="margin-top:8px">Changes are saved directly to the Laravel database.</p>
        </div>
        <a class="button button-light" href="{{ route('admin.module', $module) }}">Back to {{ str($module)->headline() }}</a>
    </div>

    @if ($record && isset($config['readonly']))
        <section class="panel" style="margin-bottom:24px">
            <h2 style="color:var(--primary);margin-bottom:16px">Request Details</h2>
            <div class="grid grid-2">
                @foreach ($config['readonly'] as $field)
                    <div>
                        <span class="badge">{{ str($field)->headline() }}</span>
                        <p style="margin-top:8px">{{ data_get($record, $field) ?: '-' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($record && in_array($module, ['guards', 'incidents'], true))
        <section class="panel" style="margin-bottom:24px">
            <h2 style="color:var(--primary);margin-bottom:16px">Uploaded Files</h2>
            @if ($module === 'guards')
                @if ($record->profile_photo_path)
                    <p><span class="badge gold">Profile Photo</span> <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->profile_photo_path) }}" target="_blank" rel="noopener">Open file</a></p>
                @endif
                @forelse (($record->documents ?? []) as $document)
                    <p><span class="badge">Document</span> <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($document['path'] ?? $document) }}" target="_blank" rel="noopener">{{ $document['name'] ?? basename($document) }}</a></p>
                @empty
                    <p class="muted">No guard documents uploaded yet.</p>
                @endforelse
            @endif
            @if ($module === 'incidents')
                @forelse (($record->evidence_paths ?? []) as $evidence)
                    <p><span class="badge">Evidence</span> <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($evidence['path'] ?? $evidence) }}" target="_blank" rel="noopener">{{ $evidence['name'] ?? basename($evidence) }}</a></p>
                @empty
                    <p class="muted">No incident evidence uploaded yet.</p>
                @endforelse
            @endif
        </section>
    @endif

    <form class="panel form" method="post" enctype="multipart/form-data" action="{{ $record ? route('admin.resources.update', [$module, $record->getKey()]) : route('admin.resources.store', $module) }}">
        @csrf
        @if ($record)
            @method('PATCH')
        @endif

        <div class="field-grid">
            @foreach ($config['fields'] as $name => $field)
                @php
                    $type = $field['type'] ?? 'text';
                    $value = old($name, $record ? data_get($record, $name) : '');
                    if ($name === 'benefits' && is_array($value)) {
                        $value = implode("\n", $value);
                    }
                    if ($name === 'faqs' && is_array($value)) {
                        $value = collect($value)->map(fn ($faq) => ($faq['question'] ?? '').' | '.($faq['answer'] ?? ''))->implode("\n");
                    }
                    if ($name === 'assigned_guard_ids' && is_array($value)) {
                        $value = implode("\n", $value);
                    }
                    if ($value instanceof \Carbon\CarbonInterface) {
                        $value = in_array($type, ['datetime-local'], true) ? $value->format('Y-m-d\TH:i') : $value->format('Y-m-d');
                    }
                @endphp

                @if ($type === 'checkbox')
                    <label style="display:flex;grid-template-columns:auto 1fr;align-items:center;gap:10px;text-transform:none;font-size:14px">
                        <input style="width:auto;min-height:auto" type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)>
                        {{ $field['label'] }}
                    </label>
                @elseif ($type === 'file')
                    <label>
                        {{ $field['label'] }}
                        <input
                            type="file"
                            name="{{ ! empty($field['multiple']) ? $name.'[]' : $name }}"
                            @if (! empty($field['multiple'])) multiple @endif
                            @isset($field['accept']) accept="{{ $field['accept'] }}" @endisset
                        >
                        @isset($field['hint'])
                            <span class="muted" style="text-transform:none;font-weight:500">{{ $field['hint'] }}</span>
                        @endisset
                    </label>
                @else
                    <label>
                        {{ $field['label'] }}
                        @if ($type === 'textarea')
                            <textarea name="{{ $name }}">{{ $value }}</textarea>
                        @elseif ($type === 'select')
                            <select name="{{ $name }}">
                                @foreach (($field['options'] ?? []) as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}">
                        @endif
                        @isset($field['hint'])
                            <span class="muted" style="text-transform:none;font-weight:500">{{ $field['hint'] }}</span>
                        @endisset
                    </label>
                @endif
            @endforeach
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap">
            <button class="button button-gold" type="submit">{{ $record ? 'Save Changes' : 'Create Record' }}</button>
            <a class="button button-light" href="{{ route('admin.module', $module) }}">Cancel</a>
        </div>
    </form>

    @if ($module === 'quotes' && $record && $record->status !== 'converted to client')
        <form class="panel" method="post" action="{{ route('admin.quotes.convert', $record) }}" style="margin-top:24px">
            @csrf
            <div class="toolbar" style="margin-bottom:0">
                <div>
                    <span class="badge gold">Conversion Action</span>
                    <h2 style="color:var(--primary);margin:12px 0 0">Convert quote to client</h2>
                    <p class="muted">Creates a client profile from this quote and marks the quote as converted.</p>
                </div>
                <button class="button button-dark" type="submit">Convert to Client</button>
            </div>
        </form>
    @endif
@endsection
