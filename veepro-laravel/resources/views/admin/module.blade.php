@extends('layouts.admin', ['heading' => $title, 'title' => 'VEEPRO — '.$title])
@section('content')
<section class="resource-page">
    @php($hasActions = count($editableFields) || in_array($module, ['user-feedback', 'subscriptions'], true))
    @php($importableModules = ['countries','regions','locations','proxy-servers','packages','feature-manager','coupon-codes'])
    @php($canBulkImport = in_array($module, $importableModules, true))
    @php($isEditorOpen = (bool) $editing || request()->boolean('create'))
    @php($descriptions = ['locations' => 'Control availability, regions and package access.', 'proxy-servers' => 'Monitor endpoint health, capacity and maintenance.', 'packages' => 'Manage plans, pricing and premium access.', 'payments' => 'Review payment activity and financial records.', 'subscriptions' => 'Manage customer plans, renewals and access.', 'email-delivery-logs' => 'Monitor delivery status and retry eligible failures.', 'audit-logs' => 'Read-only security history for administrator actions.', 'system-health' => 'Review application, database and integration health.'])
    <div class="toolbar module-heading"><div><span class="eyebrow">VEEPRO VPN / Admin</span><h1>{{ $title }}</h1><p>{{ $descriptions[$module] ?? 'Manage '.strtolower($title).' from the VEEPRO control plane.' }}</p></div><div class="toolbar-actions"><a class="secondary" href="{{ route('admin.module', ['module' => $module]) }}">Refresh</a>@if($canBulkImport)<button class="secondary" type="button" data-import-open><span aria-hidden="true">⇧</span> Bulk Import</button>@endif @if(count($editableFields))<a class="primary" href="{{ route('admin.module', ['module' => $module, 'create' => 1]) }}">{{ $editing ? 'Edit record' : 'Add '.Str::singular($title) }}</a>@endif</div></div>
    @if($canBulkImport) @include('admin.partials.import-drawer') @endif
    <div class="admin-grid admin-summary-grid"><article class="admin-card"><span class="admin-kicker">Total records</span><strong class="metric">{{ $total === null ? '—' : number_format($total) }}</strong><small>Current MySQL records</small></article><article class="admin-card"><span class="admin-kicker">View</span><strong class="metric">{{ $perPage }}</strong><small>Records per page</small></article><article class="admin-card"><span class="admin-kicker">Status</span><strong class="metric">Live</strong><small>Connected admin workspace</small></article></div>
    @if(count($editableFields) && $isEditorOpen)
    <div class="vp-drawer-backdrop" data-module-drawer>
    <form id="record-form" class="vp-drawer module-form admin-record-editor" method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.module.update', [$module, $editing->id ?? $editing->key]) : route('admin.module.store', $module) }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <div class="vp-drawer-head"><div><span class="eyebrow">{{ $title }}</span><h2>{{ $editing ? 'Edit record' : 'Create record' }}</h2><p>Save changes securely to MySQL.</p></div><a class="vp-drawer-close" href="{{ route('admin.module', $module) }}" aria-label="Close editor">×</a></div>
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
                    @if($field === 'flag' && $module === 'countries')
                        <input type="file" name="flag" accept="image/png,image/webp,image/svg+xml">
                        @if($editing && preg_match('/^(https?:\/\/|\/storage\/|data:image\/)/i', (string) ($editing->flag ?? '')))<img class="country-flag-image flag-preview" src="{{ $editing->flag }}" alt="Current country flag">@endif
                        <label class="checkbox-label"><input type="checkbox" name="removeFlag" value="1"> Remove custom flag</label>
                    @elseif($field === 'password')
                        <input type="password" name="{{ $field }}" value="" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
                    @elseif(in_array($field, ['description', 'body', 'htmlContent', 'textContent', 'value', 'tokens', 'packageIds', 'serverIds', 'billingCycles'], true))
                        <textarea name="{{ $field }}" rows="3" {{ !$editing && in_array($field, ['value'], true) ? 'required' : '' }}>{{ $isSecret ? '' : $fieldValue }}</textarea>
                    @elseif(in_array($field, ['countryId', 'regionId', 'locationId', 'packageId'], true))
                        @php($options = $field === 'countryId' ? $countries : ($field === 'regionId' ? $regions : ($field === 'locationId' ? $locations : $packages)))
                        <select name="{{ $field }}"><option value="">Select {{ \Illuminate\Support\Str::headline($field) }}</option>@foreach($options as $option)<option value="{{ $option->id }}" @selected((string)$fieldValue === (string)$option->id)>@if($field === 'countryId'){{ $option->flag ?? '🌐' }} @endif{{ $option->name }}@if(isset($option->city)) · {{ $option->city }}@endif</option>@endforeach</select>
                    @elseif(in_array($field, ['packageIds', 'serverIds'], true))
                        @php($options = $field === 'packageIds' ? $packages : $servers)
                        @php($selectedIds = is_array($fieldValue) ? $fieldValue : array_filter(array_map('trim', preg_split('/[,\s]+/', (string)$fieldValue) ?: [])))
                        <select name="{{ $field }}[]" multiple size="4" aria-label="{{ Illuminate\Support\Str::headline($field) }}">@foreach($options as $option)<option value="{{ $option->id }}" @selected(in_array((string)$option->id, array_map('strval', $selectedIds), true))>{{ $option->name }}@if(isset($option->identifier)) · {{ $option->identifier }}@endif</option>@endforeach</select>
                    @elseif($field === 'protocol')
                        <select name="protocol"><option value="">Select protocol</option>@foreach(['http','https','socks5','wireguard'] as $protocol)<option value="{{ $protocol }}" @selected((string)$fieldValue === $protocol)>{{ strtoupper($protocol) }}</option>@endforeach</select>
                    @elseif(in_array($field, ['enabled', 'active', 'maintenance', 'dismissible', 'countdownEnabled', 'firstTimeOnly', 'unlimitedBandwidth', 'popular', 'published', 'bannerEnabled', 'autoPopupEnabled'], true))
                        <x-admin.toggle name="{{ $field }}" :checked="filter_var($fieldValue, FILTER_VALIDATE_BOOLEAN)" />
                    @elseif(in_array($field, ['startsAt', 'endsAt', 'expiresAt', 'scheduledAt'], true))
                        <input class="vp-date-control" type="datetime-local" name="{{ $field }}" value="{{ $fieldValue ? str_replace(' ', 'T', substr((string) $fieldValue, 0, 16)) : '' }}">
                    @elseif(in_array($field, ['lightBackgroundColor', 'darkBackgroundColor', 'lightTextColor', 'darkTextColor'], true) && preg_match('/^#[0-9a-f]{6}$/i', (string) $fieldValue))
                        <input type="color" name="{{ $field }}" value="{{ $fieldValue }}">
                    @else
                        <input type="text" name="{{ $field }}" value="{{ $isSecret ? '' : $fieldValue }}" {{ in_array($field, ['email', 'name', 'key'], true) && !$editing ? 'required' : '' }}>
                    @endif
                </label>
            @endforeach
        </div>
        <div class="vp-drawer-footer"><a class="secondary" href="{{ route('admin.module', $module) }}">Cancel</a><button class="primary" type="submit">{{ $editing ? 'Save changes' : 'Create record' }}</button></div>
    </form>
    </div>
    @if($editing && $module === 'packages')
        <div class="admin-card toolbar-actions package-actions">
            <form method="post" action="{{ route('admin.module.package-duplicate', $editing->id) }}" class="inline-form">@csrf<button class="secondary" type="submit">Duplicate package</button></form>
            <form method="post" action="{{ route('admin.module.package-active', $editing->id) }}" class="inline-form">@csrf<input type="hidden" name="active" value="{{ $editing->active ? 0 : 1 }}"><button class="secondary" type="submit">{{ $editing->active ? 'Deactivate package' : 'Activate package' }}</button></form>
        </div>
    @endif
    @endif
    @if($module === 'roles-permissions' && $permissions->isNotEmpty() && request()->filled('permissions'))
        <form class="admin-card module-form" method="post" action="{{ route('admin.module.permissions', request()->query('permissions')) }}">
            @csrf
            <div class="toolbar"><h3>Assign permissions</h3><a class="secondary" href="{{ route('admin.module', $module) }}">Close</a></div>
            <div class="form-grid">@foreach($permissions as $permission)<label class="permission-toggle"><span>{{ $permission->name }}</span><x-admin.toggle name="permissionIds[]" value="{{ $permission->id }}" :with-hidden="false" :checked="in_array($permission->id, $assignedPermissionIds, true)" /></label>@endforeach</div>
            <div class="toolbar-actions"><button class="primary" type="submit">Save permissions</button></div>
        </form>
    @endif
    @if($module === 'support-tickets' && request()->filled('ticket'))
        <div class="admin-card module-form"><div class="toolbar"><h3>Ticket conversation</h3></div>@forelse($ticketMessages as $message)<article class="admin-notice {{ $message->internal ? 'warning' : 'success' }}"><strong>{{ $message->authorEmail }}</strong><small>{{ $message->createdAt }}</small><p>{{ $message->body }}</p></article>@empty<p>No messages yet.</p>@endforelse</div>
        <form class="admin-card module-form" method="post" action="{{ route('admin.module.ticket-message', request()->query('ticket')) }}">
            @csrf
            <div class="toolbar"><h3>Add ticket reply</h3><a class="secondary" href="{{ route('admin.module', $module) }}">Close</a></div>
            <label><span>Message</span><textarea name="body" rows="5" required>{{ old('body') }}</textarea></label>
            <label><span>Internal note</span><x-admin.toggle name="internal" label="Keep this reply private" /></label>
            <div class="toolbar-actions"><button class="primary" type="submit">Add reply</button></div>
        </form>
    @endif
    @if($module === 'email-smtp')
        <div class="admin-card module-form"><div class="toolbar"><h3>SMTP diagnostics</h3></div><div class="toolbar-actions"><form method="post" action="{{ route('admin.module.smtp-test') }}" class="inline-form">@csrf<button class="secondary" type="submit">Test connection</button></form></div><form method="post" action="{{ route('admin.module.smtp-send-test') }}" class="form-grid">@csrf<label><span>Recipient email</span><input type="email" name="recipientEmail" required></label><label><span>Subject</span><input type="text" name="subject" value="VEEPRO SMTP test"></label><label><span>Message</span><textarea name="message" rows="3">SMTP delivery is working.</textarea></label><div class="toolbar-actions"><button class="primary" type="submit">Send test email</button></div></form></div>
    @endif
    @if(in_array($module, ['database-infrastructure', 'system-health'], true) && is_array($diagnostics))
        <div class="admin-card module-form"><div class="toolbar"><h3>Runtime diagnostics</h3><a class="secondary" href="{{ route('admin.module', $module) }}">Refresh</a></div><div class="admin-grid"><article class="admin-card"><span class="admin-kicker">MySQL</span><strong class="metric">{{ $diagnostics['database']['status'] }}</strong><small>{{ $diagnostics['database']['detail'] }}@if($diagnostics['database']['responseMs'] !== null) · {{ $diagnostics['database']['responseMs'] }} ms @endif</small></article><article class="admin-card"><span class="admin-kicker">PHP runtime</span><strong class="metric">{{ $diagnostics['php'] }}</strong><small>{{ $diagnostics['environment'] }} environment</small></article><article class="admin-card"><span class="admin-kicker">Proxy servers</span><strong class="metric">{{ $diagnostics['activeProxyServers'] === null ? '—' : $diagnostics['activeProxyServers'].' / '.$diagnostics['proxyServers'] }}</strong><small>Enabled and not in maintenance</small></article><article class="admin-card"><span class="admin-kicker">Integrations</span><strong class="metric">{{ $diagnostics['stripe'] ? 'Stripe configured' : 'Stripe missing' }}</strong><small>{{ $diagnostics['smtp'] ? 'SMTP configured' : 'SMTP missing' }}</small></article></div></div>
    @endif
    @if($module === 'integrations')
        <div class="admin-card module-form"><div class="toolbar"><h3>Stripe diagnostics</h3><p>Credentials remain server-side and are never rendered.</p></div><div class="toolbar-actions"><form method="post" action="{{ route('admin.module.stripe-test') }}" class="inline-form">@csrf<input type="hidden" name="mode" value="test"><button class="secondary" type="submit">Test test mode</button></form><form method="post" action="{{ route('admin.module.stripe-test') }}" class="inline-form">@csrf<input type="hidden" name="mode" value="live"><button class="secondary" type="submit">Test live mode</button></form></div></div>
    @endif
    @if($module === 'offers-campaigns' && is_array($campaignAnalytics))
        <div id="campaign-analytics" class="admin-card module-form"><div class="toolbar"><div><h3>Campaign analytics</h3><p>Read-only event totals for campaign <code>{{ $campaignAnalytics['campaignId'] }}</code>.</p></div><a class="secondary" href="{{ route('admin.module', $module) }}">Close</a></div><div class="admin-grid">
            @foreach([['Impressions', $campaignAnalytics['impressions']], ['Clicks', $campaignAnalytics['clicks']], ['Dismissals', $campaignAnalytics['dismissals']], ['Checkout starts', $campaignAnalytics['checkoutStarts']], ['Purchases', $campaignAnalytics['successfulPurchases']], ['Conversion rate', $campaignAnalytics['conversionRate'].'%'], ['Attributed revenue', number_format((float) $campaignAnalytics['attributedRevenue'], 2)]] as $metric)
                <article class="admin-card"><span class="admin-kicker">{{ $metric[0] }}</span><strong class="metric">{{ $metric[1] }}</strong></article>
            @endforeach
        </div></div>
    @endif
    @if($module === 'backups-restore')
        <div class="admin-card module-form"><div class="toolbar"><h3>Database backups</h3><p>Backups are written only to the server-side <code>BACKUP_DIR</code>; no database records are deleted.</p><form method="post" action="{{ route('admin.module.backup-create') }}">@csrf<button class="primary" type="submit" data-loading-label="Creating…">Create backup</button></form></div>@forelse($backups as $backup)<div class="setting"><div class="grow"><strong>{{ $backup['name'] }}</strong><small>{{ number_format($backup['sizeBytes']) }} bytes · {{ $backup['createdAt'] }}</small></div><form method="post" action="{{ route('admin.module.backup-delete', $backup['name']) }}" data-confirm="Delete this backup file? The backup file will be removed from the server.">@csrf @method('DELETE')<button class="danger" type="submit">Delete</button></form></div>@empty<p>No server-side SQL backups found.</p>@endforelse</div>
    @endif
    <form class="table-toolbar" method="get" action="{{ route('admin.module', ['module' => $module]) }}">
        <input type="hidden" name="sort" value="{{ $sortColumn }}"><input type="hidden" name="direction" value="{{ $direction }}">
        <input class="search" type="search" name="search" value="{{ $search }}" placeholder="Search this module…" aria-label="Search {{ $title }}">
        <button class="primary" type="submit">Search</button>
        @if($search !== '')<a class="secondary" href="{{ route('admin.module', ['module' => $module]) }}">Clear</a>@endif
    </form>
    @include('admin.partials.module-table')
    @if(false)
    <div class="admin-card table-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr>@forelse($columns as $column)@php($nextDirection = $sortColumn === $column && $direction === 'asc' ? 'desc' : 'asc')<th><a class="table-sort" href="{{ route('admin.module', array_merge(['module' => $module], request()->except('page'), ['sort' => $column, 'direction' => $nextDirection])) }}">{{ Str::headline($column) }} @if($sortColumn === $column){{ $direction === 'asc' ? '↑' : '↓' }}@else↕@endif</a></th>@empty<th>Records</th>@endforelse @if($hasActions)<th>Actions</th>@endif</tr></thead><tbody>
        @forelse($rows as $row)<tr>@foreach($columns as $column)@php($value = $row->{$column} ?? null)@php($settingRowKey = (string) ($row->key ?? ''))@php($sensitive = preg_match('/password|secret|token|credential|private.?key|apikey|hash/i', $column) || ($table === 'GlobalSetting' && $column === 'value' && preg_match('/password|secret|token|credential|apikey|privatekey/i', $settingRowKey)))<td>{{ $sensitive && $value !== null ? '••••••••' : (is_scalar($value) || $value === null ? (string) ($value ?? '—') : json_encode($value)) }}</td>@endforeach @if($hasActions) @php($rowKey = $row->id ?? $row->key)<td class="row-actions">@if(count($editableFields))<a class="secondary" href="{{ route('admin.module', [$module, 'edit' => $rowKey]) }}#record-form">Edit</a>@if($module === 'offers-campaigns')<a class="secondary" href="{{ route('admin.module', [$module, 'analytics' => $rowKey]) }}#campaign-analytics">Analytics</a>@endif @if($module === 'roles-permissions')<a class="secondary" href="{{ route('admin.module', [$module, 'permissions' => $rowKey]) }}">Permissions</a>@endif @if($module === 'support-tickets')<a class="secondary" href="{{ route('admin.module', [$module, 'ticket' => $rowKey]) }}">Reply</a>@endif @if($module === 'email-templates')<form method="post" action="{{ route('admin.module.email-template-restore', $rowKey) }}" class="inline-form">@csrf<button class="secondary" type="submit">Restore</button></form><form method="post" action="{{ route('admin.module.email-template-test', $rowKey) }}" class="inline-form">@csrf<input type="email" name="recipientEmail" placeholder="recipient email" required><button class="secondary" type="submit">Send test</button></form>@endif<form method="post" action="{{ route('admin.module.destroy', [$module, $rowKey]) }}" data-confirm="Remove this record? This operation cannot be undone." class="inline-form">@csrf @method('DELETE')<button class="danger" type="submit">Remove</button></form>@else @if($module === 'user-feedback')<form method="post" action="{{ route('admin.module.feedback-status', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="reviewed" value="1"><button class="secondary" type="submit">Mark reviewed</button></form><form method="post" action="{{ route('admin.module.feedback-status', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="resolved" value="1"><button class="secondary" type="submit">Resolve</button></form>@elseif($module === 'subscriptions')<form method="post" action="{{ route('admin.module.subscription-change', $rowKey) }}" class="inline-form"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="text" name="packageSlug" placeholder="package slug" required><select name="billingCycle"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select><button class="secondary" type="submit">Change plan</button></form><form method="post" action="{{ route('admin.module.subscription-cancel', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="immediately" value="0"><button class="secondary" type="submit">Cancel at period end</button></form><form method="post" action="{{ route('admin.module.subscription-resume', $rowKey) }}" class="inline-form">@csrf<button class="secondary" type="submit">Resume</button></form>@endif @endif</td>@endif</tr>@empty<tr><td colspan="{{ max(1, count($columns) + ($hasActions ? 1 : 0)) }}">No records found in this module.</td></tr>@endforelse
    </tbody></table></div></div>
    @endif
    @if($total !== null && $total > $perPage)<div class="toolbar"><small>Showing {{ (($page - 1) * $perPage) + 1 }}–{{ min($page * $perPage, $total) }} of {{ $total }}</small><div class="toolbar-actions">@if($page > 1)<a class="secondary" href="{{ route('admin.module', array_merge(['module' => $module], request()->except('page'), ['page' => $page - 1])) }}">Previous</a>@endif @if($page * $perPage < $total)<a class="secondary" href="{{ route('admin.module', array_merge(['module' => $module], request()->except('page'), ['page' => $page + 1])) }}">Next</a>@endif</div></div>@endif
</section>
@if($isEditorOpen && count($editableFields))
<script>(()=>{const layer=document.querySelector('[data-module-drawer]');if(!layer)return;document.addEventListener('keydown',e=>{if(e.key==='Escape')window.location.href='{{ route('admin.module', $module) }}'});layer.addEventListener('click',e=>{if(e.target===layer)window.location.href='{{ route('admin.module', $module) }}'});layer.querySelector('input,select,textarea')?.focus()})();</script>
@endif
@endsection
