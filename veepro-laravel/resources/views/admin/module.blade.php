@extends('layouts.admin', ['heading' => $title, 'title' => 'VEEPRO — '.$title])
@section('content')
<section class="resource-page">
    <div class="toolbar"><div><h2>{{ $title }}</h2><p>Live records from the legacy <code>{{ $table }}</code> MySQL table. Sensitive values are masked.</p></div><a class="secondary" href="{{ route('admin.module', ['module' => $module]) }}">Refresh</a></div>
    <form class="table-toolbar" method="get" action="{{ route('admin.module', ['module' => $module]) }}">
        <input class="search" type="search" name="search" value="{{ $search }}" placeholder="Search this module…" aria-label="Search {{ $title }}">
        <button class="primary" type="submit">Search</button>
        @if($search !== '')<a class="secondary" href="{{ route('admin.module', ['module' => $module]) }}">Clear</a>@endif
    </form>
    <div class="admin-card table-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr>@forelse($columns as $column)<th>{{ $column }}</th>@empty<th>Records</th>@endforelse</tr></thead><tbody>
        @forelse($rows as $row)<tr>@foreach($columns as $column)@php($value = $row->{$column} ?? null)@php($sensitive = preg_match('/password|secret|token|credential|private.?key|hash/i', $column))<td>{{ $sensitive && $value !== null ? '••••••••' : (is_scalar($value) || $value === null ? (string) ($value ?? '—') : json_encode($value)) }}</td>@endforeach</tr>@empty<tr><td colspan="{{ max(1, count($columns)) }}">No records found in this module.</td></tr>@endforelse
    </tbody></table></div></div>
    @if($total !== null && $total > $perPage)<div class="toolbar"><small>Showing {{ (($page - 1) * $perPage) + 1 }}–{{ min($page * $perPage, $total) }} of {{ $total }}</small><div class="toolbar-actions">@if($page > 1)<a class="secondary" href="{{ route('admin.module', ['module' => $module, 'page' => $page - 1, 'search' => $search]) }}">Previous</a>@endif @if($page * $perPage < $total)<a class="secondary" href="{{ route('admin.module', ['module' => $module, 'page' => $page + 1, 'search' => $search]) }}">Next</a>@endif</div></div>@endif
</section>
@endsection
