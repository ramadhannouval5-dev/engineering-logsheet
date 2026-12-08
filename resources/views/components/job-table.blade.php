@props(['rows'])
<div class="table-scroll" tabindex="0" role="region" aria-label="Daftar work order">
<table class="job-table">
    <thead><tr><th>Work Order</th><th>Area</th><th>Operator</th><th>Tenggat</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    @forelse($rows as $row)
        @php($isLate = $row->due_date < today()->toDateString() && !in_array($row->status, \App\Support\Logsheet::CLOSED))
        <tr>
            <td><a class="table-title" href="{{ route('jobs.show', $row->id) }}">{{ $row->title }}</a><small class="table-code">{{ $row->code }}</small></td>
            <td>{{ $row->area }}</td>
            <td><span class="mini-avatar">{{ mb_substr($row->operator, 0, 1) }}</span>{{ $row->operator }}</td>
            <td><span @class(['date-danger' => $isLate])>{{ \Carbon\Carbon::parse($row->due_date)->locale('id')->translatedFormat('d M Y') }}</span></td>
            <td><x-badge :value="$row->status" /></td>
            <td><a class="icon-button table-action" href="{{ route('jobs.show', $row->id) }}" aria-label="Buka {{ $row->code }}" title="Lihat detail"><i data-lucide="chevron-right"></i></a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada work order yang cocok.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
