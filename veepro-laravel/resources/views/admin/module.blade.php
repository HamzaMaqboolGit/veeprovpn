@extends('layouts.admin', ['heading' => $title, 'title' => 'VEEPRO — '.$title])
@section('content')
<section class="resource-page">
    @php($hasActions = count($editableFields) || in_array($module, ['user-feedback', 'subscriptions'], true))
    <div class="toolbar"><div><h2>{{ $title }}</h2><p>Live records from the legacy <code>{{ $table }}</code> MySQL table. Sensitive values are masked.</p></div><div class="toolbar-actions"><a class="secondary" href="{{ route('admin.module', ['module' => $module]) }}">Refresh</a>@if(count($editableFields))<a class="primary" href="#record-form">{{ $editing ? 'Edit record' : 'Create record' }}</a>@endif</div></div>
    @if(session('status'))<div class="admin-notice success" role="status"><span>{{ session('status') }}</span></div>@endif
    @if($errors->any())<div class="admin-notice error" role="alert"><span>{{ $errors->first() }}</span></div>@endif
    @if(count($editableFields))
    <form id="record-form" class="admin-card module-form" method="post" action="{{ $editing ? route('admin.module.update', [$module, $editing->id ?? $editing->key]) : route('admin.module.store', $module) }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <div class="toolbar"><h3>{{ $editing ? 'Edit record' : 'Create record' }}</h3>@if($editing)<a class="secondary" href="{{ route('admin.module', $module) }}">Cancel</a>@endif</div>
        <div class="form-grid">
            @foreach($editableFields as $field)
                @php($fieldValue = old($field, $editing->{$field} ?? ''))
                @php($settingKey = (string) ($editing->key ?? ''))
                @php($isSecret = preg_match('/password|secret|token|credential|apikey|privatekey/i', $field) || ($field === 'value' && preg_match('/password|secret|token|credential|apikey|privatekey/i', $settingKey)))
                @if($field === 'value' && !$isSecret && is_string($fieldValue))
                    @php($decodedFieldValue = json_decode($fieldValue, true))
                    @php($fieldValue = json_last_error() === JSON_ERROR_NONE ? (is_scalar($decodedFieldValue) || $decodedFieldValue === null ? (string) $decodedFieldValue : json_encode($decodedFieldValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) : $fieldValue)
                @endif
                <label><span>{{ Illuminate\Support\Str::headline($field) }}</span>
                    @if($field === 'password')
                        <input type="password" name="{{ $field }}" value="" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
                    @elseif(in_array($field, ['description', 'body', 'htmlContent', 'textContent', 'value', 'tokens'], true))
                        <textarea name="{{ $field }}" rows="3" {{ !$editing && in_array($field, ['value'], true) ? 'required' : '' }}>{{ $isSecret ? '' : $fieldValue }}</textarea>
                    @elseif(in_array($field, ['enabled', 'active', 'maintenance', 'dismissible', 'countdownEnabled', 'firstTimeOnly'], true))
                        <input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}" value="1" @checked(filter_var($fieldValue, FILTER_VALIDATE_BOOLEAN))>
                    @else
                        <input type="text" name="{{ $field }}" value="{{ $isSecret ? '' : $fieldValue }}" {{ in_array($field, ['email', 'name', 'key'], true) && !$editing ? 'required' : '' }}>
                    @endif
                </label>
            @endforeach
        </div>
        <div class="toolbar-actions"><button class="primary" type="submit">{{ $editing ? 'Save changes' : 'Create record' }}</button></div>
    </form>
    @endif
    @if($module === 'roles-permissions' && $permissions->isNotEmpty() && request()->filled('permissions'))
        <form class="admin-card module-form" method="post" action="{{ route('admin.module.permissions', request()->query('permissions')) }}">
            @csrf
            <div class="toolbar"><h3>Assign permissions</h3><a class="secondary" href="{{ route('admin.module', $module) }}">Close</a></div>
            <div class="form-grid">@foreach($permissions as $permission)<label><span>{{ $permission->name }}</span><input type="checkbox" name="permissionIds[]" value="{{ $permission->id }}" @checked(in_array($permission->id, $assignedPermissionIds, true))></label>@endforeach</div>
            <div class="toolbar-actions"><button class="primary" type="submit">Save permissions</button></div>
        </form>
    @endif
    @if($module === 'support-tickets' && request()->filled('ticket'))
        <div class="admin-card module-form"><div class="toolbar"><h3>Ticket conversation</h3></div>@forelse($ticketMessages as $message)<article class="admin-notice {{ $message->internal ? 'warning' : 'success' }}"><strong>{{ $message->authorEmail }}</strong><small>{{ $message->createdAt }}</small><p>{{ $message->body }}</p></article>@empty<p>No messages yet.</p>@endforelse</div>
        <form class="admin-card module-form" method="post" action="{{ route('admin.module.ticket-message', request()->query('ticket')) }}">
            @csrf
            <div class="toolbar"><h3>Add ticket reply</h3><a class="secondary" href="{{ route('admin.module', $module) }}">Close</a></div>
            <label><span>Message</span><textarea name="body" rows="5" required>{{ old('body') }}</textarea></label>
            <label><span>Internal note</span><input type="hidden" name="internal" value="0"><input type="checkbox" name="internal" value="1"></label>
            <div class="toolbar-actions"><button class="primary" type="submit">Add reply</button></div>
        </form>
    @endif
    @if($module === 'email-smtp')
        <div class="admin-card module-form"><div class="toolbar"><h3>SMTP diagnostics</h3></div><div class="toolbar-actions"><form method="post" action="{{ route('admin.module.smtp-test') }}" class="inline-form">@csrf<button class="secondary" type="submit">Test connection</button></form></div><form method="post" action="{{ route('admin.module.smtp-send-test') }}" class="form-grid">@csrf<label><span>Recipient email</span><input type="email" name="recipientEmail" required></label><label><span>Subject</span><input type="text" name="subject" value="VEEPRO SMTP test"></label><label><span>Message</span><textarea name="message" rows="3">SMTP delivery is working.</textarea></label><div class="toolbar-actions"><button class="primary" type="submit">Send test email</button></div></form></div>
    @endif
    <form class="table-toolbar" method="get" action="{{ route('admin.module', ['module' => $module]) }}">
        <input class="search" type="search" name="search" value="{{ $search }}" placeholder="Search this module…" aria-label="Search {{ $title }}">
        <button class="primary" type="submit">Search</button>
        @if($search !== '')<a class="secondary" href="{{ route('admin.module', ['module' => $module]) }}">Clear</a>@endif
    </form>
    <div class="admin-card table-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr>@forelse($columns as $column)<th>{{ $column }}</th>@empty<th>Records</th>@endforelse @if($hasActions)<th>Actions</th>@endif</tr></thead><tbody>
        @forelse($rows as $row)<tr>@foreach($columns as $column)@php($value = $row->{$column} ?? null)@php($settingRowKey = (string) ($row->key ?? ''))@php($sensitive = preg_match('/password|secret|token|credential|private.?key|apikey|hash/i', $column) || ($table === 'GlobalSetting' && $column === 'value' && preg_match('/password|secret|token|credential|apikey|privatekey/i', $settingRowKey)))<td>{{ $sensitive && $value !== null ? '••••••••' : (is_scalar($value) || $value === null ? (string) ($value ?? '—') : json_encode($value)) }}</td>@endforeach @if($hasActions) @php($rowKey = $row->id ?? $row->key)<td class="row-actions">@if(count($editableFields))<a class="secondary" href="{{ route('admin.module', [$module, 'edit' => $rowKey]) }}#record-form">Edit</a>@if($module === 'roles-permissions')<a class="secondary" href="{{ route('admin.module', [$module, 'permissions' => $rowKey]) }}">Permissions</a>@endif @if($module === 'support-tickets')<a class="secondary" href="{{ route('admin.module', [$module, 'ticket' => $rowKey]) }}">Reply</a>@endif @if($module === 'email-templates')<form method="post" action="{{ route('admin.module.email-template-restore', $rowKey) }}" class="inline-form">@csrf<button class="secondary" type="submit">Restore</button></form><form method="post" action="{{ route('admin.module.email-template-test', $rowKey) }}" class="inline-form">@csrf<input type="email" name="recipientEmail" placeholder="recipient email" required><button class="secondary" type="submit">Send test</button></form>@endif<form method="post" action="{{ route('admin.module.destroy', [$module, $rowKey]) }}" onsubmit="return confirm('Remove this record?');" class="inline-form">@csrf @method('DELETE')<button class="danger" type="submit">Remove</button></form>@else @if($module === 'user-feedback')<form method="post" action="{{ route('admin.module.feedback-status', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="reviewed" value="1"><button class="secondary" type="submit">Mark reviewed</button></form><form method="post" action="{{ route('admin.module.feedback-status', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="resolved" value="1"><button class="secondary" type="submit">Resolve</button></form>@elseif($module === 'subscriptions')<form method="post" action="{{ route('admin.module.subscription-change', $rowKey) }}" class="inline-form"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="text" name="packageSlug" placeholder="package slug" required><select name="billingCycle"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select><button class="secondary" type="submit">Change plan</button></form><form method="post" action="{{ route('admin.module.subscription-cancel', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="immediately" value="0"><button class="secondary" type="submit">Cancel at period end</button></form><form method="post" action="{{ route('admin.module.subscription-resume', $rowKey) }}" class="inline-form">@csrf<button class="secondary" type="submit">Resume</button></form>@endif @endif</td>@endif</tr>@empty<tr><td colspan="{{ max(1, count($columns) + ($hasActions ? 1 : 0)) }}">No records found in this module.</td></tr>@endforelse
    </tbody></table></div></div>
    @if($total !== null && $total > $perPage)<div class="toolbar"><small>Showing {{ (($page - 1) * $perPage) + 1 }}–{{ min($page * $perPage, $total) }} of {{ $total }}</small><div class="toolbar-actions">@if($page > 1)<a class="secondary" href="{{ route('admin.module', ['module' => $module, 'page' => $page - 1, 'search' => $search]) }}">Previous</a>@endif @if($page * $perPage < $total)<a class="secondary" href="{{ route('admin.module', ['module' => $module, 'page' => $page + 1, 'search' => $search]) }}">Next</a>@endif</div></div>@endif
</section>
@endsection
