<div class="table-wrap">
    <table>
        <thead>
        <tr>
            @foreach ($columns as $column)
                <th>{{ str($column)->afterLast('.')->headline() }}</th>
            @endforeach
            @isset($module)
                <th>Actions</th>
            @endisset
        </tr>
        </thead>
        <tbody>
        @forelse ($records as $record)
            <tr>
                @foreach ($columns as $column)
                    @php($value = data_get($record, $column))
                    <td>
                        @if (is_bool($value))
                            <span class="badge {{ $value ? 'ok' : '' }}">{{ $value ? 'Yes' : 'No' }}</span>
                        @elseif ($value instanceof \Carbon\CarbonInterface)
                            {{ $value->format('M d, Y') }}
                        @elseif (is_array($value))
                            {{ implode(', ', $value) }}
                        @else
                            {{ $value ?? '-' }}
                        @endif
                    </td>
                @endforeach
                @isset($module)
                    <td>
                        @if (in_array($module, ['services', 'quotes', 'contacts', 'guards', 'deployments', 'clients', 'vehicles', 'incidents', 'blog', 'testimonials', 'careers', 'settings'], true))
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                <a class="button button-light" href="{{ route('admin.resources.edit', [$module, $record->getKey()]) }}">Edit</a>
                                <form method="post" action="{{ route('admin.resources.destroy', [$module, $record->getKey()]) }}" onsubmit="return confirm('Archive this record? It will be hidden from active lists but kept in the database.')" style="margin:0">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button-light" type="submit">Archive</button>
                                </form>
                            </div>
                        @else
                            <span class="badge">Read only</span>
                        @endif
                    </td>
                @endisset
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + (isset($module) ? 1 : 0) }}">No records yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
