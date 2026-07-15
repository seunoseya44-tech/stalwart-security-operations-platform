@extends('layouts.admin')

@section('title', $title . ' | Admin')

@section('admin-content')
    <div class="toolbar">
        <div>
            <span class="eyebrow">{{ $records->total() }} records</span>
            <h1 style="color:var(--primary);margin:14px 0 0;">{{ $title }}</h1>
            <p class="muted" style="margin-top:8px">Managed by {{ auth()->user()->roleLabel() }} access.</p>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
            @unless (in_array($module, ['contacts', 'quotes'], true))
                <a class="button button-gold" href="{{ route('admin.resources.create', $module) }}">Create</a>
            @endunless
            <a class="button button-light" href="{{ route('admin.dashboard') }}">Dashboard</a>
        </div>
    </div>

    @include('admin.partials.table', ['records' => $records, 'columns' => $columns, 'module' => $module])

    <div class="pagination">{{ $records->links() }}</div>
@endsection
