@extends('layouts.admin', ['heading' => 'Admin Users', 'title' => 'VEEPRO — Admin Users'])
@section('content')
<section class="resource-page">
    @php($open = request()->boolean('create') || $editing || $errors->any())
    <div class="toolbar module-heading"><div><span class="eyebrow">VEEPRO VPN / Administration</span><h1>Admin Users</h1><p>Manage administrator access with real roles and secure account controls.</p></div><div class="toolbar-actions"><a class="secondary" href="{{ route('admin.module', 'admin-users') }}">Refresh</a><a class="primary" href="{{ route('admin.module', ['module' => 'admin-users', 'create' => 1]) }}">Add administrator</a></div></div>
    <form class="table-toolbar" method="get" action="{{ route('admin.module', 'admin-users') }}"><input class="search" type="search" name="search" value="{{ $search }}" placeholder="Search administrators…" aria-label="Search administrators"><button class="primary" type="submit">Search</button></form>
    <div class="admin-card table-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Administrator</th><th>Phone</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)<tr><td><strong>{{ $row->name ?: 'Unnamed administrator' }}</strong><small>{{ $row->email }}</small></td><td>{{ $row->phone ?: '—' }}</td><td><span class="vp-status-badge">{{ $row->roleNames ?: '—' }}</span></td><td>{{ $row->createdAt ?: '—' }}</td><td class="row-actions"><a class="secondary" href="{{ route('admin.module', ['module' => 'admin-users', 'edit' => $row->id]) }}">Edit</a><form method="post" action="{{ route('admin.module.destroy', ['module' => 'admin-users', 'id' => $row->id]) }}" data-confirm="Remove this administrator? Their admin access will be revoked.">@csrf @method('DELETE')<button class="danger" type="submit">Remove</button></form></td></tr>
        @empty<tr><td colspan="5"><div class="vp-empty-state"><strong>No administrators found</strong><span>Add an administrator with a database-backed role to get started.</span></div></td></tr>@endforelse
    </tbody></table></div></div>
    @if($total > $perPage)<div class="toolbar"><small>Showing {{ (($page - 1) * $perPage) + 1 }}–{{ min($page * $perPage, $total) }} of {{ $total }}</small><div class="toolbar-actions">@if($page > 1)<a class="secondary" href="{{ route('admin.module', ['module' => 'admin-users', 'page' => $page - 1, 'search' => $search]) }}">Previous</a>@endif @if($page * $perPage < $total)<a class="secondary" href="{{ route('admin.module', ['module' => 'admin-users', 'page' => $page + 1, 'search' => $search]) }}">Next</a>@endif</div></div>@endif
</section>
@if($open)
<div class="vp-drawer-backdrop" data-module-drawer><form class="vp-drawer module-form" method="post" action="{{ $editing ? route('admin.module.update', ['module' => 'admin-users', 'id' => $editing->id]) : route('admin.module.store', 'admin-users') }}" data-role-picker>
    @csrf @if($editing) @method('PUT') @endif
    <div class="vp-drawer-head"><div><span class="eyebrow">Administrator access</span><h2>{{ $editing ? 'Edit administrator' : 'Add administrator' }}</h2><p>Assign a role from the configured MySQL roles.</p></div><a class="vp-drawer-close" href="{{ route('admin.module', 'admin-users') }}" aria-label="Close editor">×</a></div>
    <div class="form-grid">
        <label><span>Full name</span><input name="name" value="{{ old('name', $editing->name ?? '') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label><span>Email address</span><input type="email" name="email" value="{{ old('email', $editing->email ?? '') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label><span>Phone number</span><input name="phone" value="{{ old('phone', $editing->phone ?? '') }}" autocomplete="tel">@error('phone')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label><span>Administrator role</span><input type="search" data-role-search placeholder="Search roles…" autocomplete="off"><div class="vp-role-options" data-role-options>@foreach($roles as $role)<button type="button" data-role-option="{{ $role->id }}" data-role-label="{{ strtolower($role->name) }}">{{ $role->name }}<small>Configured database role</small></button>@endforeach</div><input type="hidden" name="roleId" data-role-value value="{{ old('roleId', $editing->roleId ?? '') }}" required><div class="vp-selected-role" data-role-selected></div>@error('roleId')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label><span>Password {{ $editing ? '(leave blank to keep current)' : '' }}</span><input type="password" name="password" autocomplete="new-password" {{ $editing ? '' : 'required' }}></label>
        <label><span>Confirm password</span><input type="password" name="password_confirmation" autocomplete="new-password" {{ $editing ? '' : 'required' }}>@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
    </div>
    <div class="vp-drawer-footer"><a class="secondary" href="{{ route('admin.module', 'admin-users') }}">Cancel</a><button class="primary" type="submit">{{ $editing ? 'Save administrator' : 'Create administrator' }}</button></div>
</form></div>
<script>
(()=>{const root=document.querySelector('[data-role-picker]');if(!root)return;const search=root.querySelector('[data-role-search]'),value=root.querySelector('[data-role-value]'),selected=root.querySelector('[data-role-selected]'),options=[...root.querySelectorAll('[data-role-option]')];const paint=()=>{const chosen=options.find(o=>o.dataset.roleOption===value.value);selected.textContent=chosen?'Selected: '+chosen.textContent.trim().split('\n')[0]:'';options.forEach(o=>o.hidden=!!search.value&&!o.dataset.roleLabel.includes(search.value.toLowerCase()))};options.forEach(o=>o.addEventListener('click',()=>{value.value=o.dataset.roleOption;search.value=o.textContent.trim().split('\n')[0];paint()}));search.addEventListener('input',paint);paint()})();
</script>
@endif
@endsection
