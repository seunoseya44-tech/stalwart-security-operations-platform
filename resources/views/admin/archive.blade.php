@extends('layouts.admin')

@section('title', 'Archived Records | Admin')

@section('admin-content')
    <div class="toolbar">
        <div>
            <span class="eyebrow">{{ $records->total() }} archived</span>
            <h1 style="color:var(--primary);margin:14px 0 0;">Archived Records</h1>
            <p class="muted" style="margin-top:8px">Restore records that were archived from active admin lists. Permanent deletion is restricted to Super Admin.</p>
        </div>
        <a class="button button-light" href="{{ route('admin.module', $module) }}">Active {{ $modules[$module] }}</a>
    </div>

    <div class="filters">
        @foreach ($modules as $slug => $label)
            <a class="filter {{ $module === $slug ? 'active' : '' }}" href="{{ route('admin.archive', $slug) }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Record</th>
                <th>Archived At</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>
                        <strong>{{ data_get($record, $labelField) ?: 'Record #'.$record->getKey() }}</strong>
                        <br>
                        <span class="muted">ID: {{ $record->getKey() }}</span>
                    </td>
                    <td>{{ optional($record->deleted_at)->format('M d, Y H:i') }}</td>
                    <td>{{ optional($record->created_at)->format('M d, Y') }}</td>
                    <td>
                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            <form method="post" action="{{ route('admin.resources.restore', [$module, $record->getKey()]) }}" style="margin:0">
                                @csrf
                                @method('PATCH')
                                <button class="button button-gold" type="submit">Restore</button>
                            </form>
                            @if (auth()->user()->isSuperAdmin())
                                <form method="post" action="{{ route('admin.resources.force-delete', [$module, $record->getKey()]) }}" onsubmit="return confirm('Permanently delete this archived record? This cannot be undone.')" style="margin:0">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button-light" type="submit">Delete Permanently</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No archived records in this module.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $records->links() }}</div>
@endsection
