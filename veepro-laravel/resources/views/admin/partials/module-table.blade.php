@php($bulkExcludedModules = ['admin-users', 'roles-permissions', 'payments', 'subscriptions', 'invoices', 'refunds', 'proxy-sessions', 'usage-analytics', 'usage-records', 'bandwidth-usage', 'audit-logs', 'backups-restore', 'login-attempts', 'stripe-webhook-events', 'email-delivery-logs'])
@php($canBulkSelect = !in_array($module, $bulkExcludedModules, true) && count($editableFields) > 0)
@php($countryLookup = $countries->keyBy('id'))
@php($regionLookup = $regions->keyBy('id'))
<div class="admin-card table-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    @if($canBulkSelect)
                        <th class="selection-cell"><input type="checkbox" data-bulk-select-all aria-label="Select all records on this page"></th>
                    @endif
                    @forelse($columns as $column)
                        @php($nextDirection = $sortColumn === $column && $direction === 'asc' ? 'desc' : 'asc')
                        <th><a class="table-sort" href="{{ route('admin.module', array_merge(['module' => $module], request()->except('page'), ['sort' => $column, 'direction' => $nextDirection])) }}">{{ Str::headline($column) }} @if($sortColumn === $column){{ $direction === 'asc' ? '↑' : '↓' }}@else↕@endif</a></th>
                    @empty
                        <th>Records</th>
                    @endforelse
                    @if($hasActions)<th>Actions</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php($rowKey = $row->id ?? $row->key)
                    <tr data-record-id="{{ $rowKey }}">
                        @if($canBulkSelect)
                            <td class="selection-cell"><input type="checkbox" data-bulk-checkbox value="{{ $rowKey }}" aria-label="Select record"></td>
                        @endif
                        @foreach($columns as $column)
                            @php($value = $row->{$column} ?? null)
                            @php($settingRowKey = (string) ($row->key ?? ''))
                            @php($sensitive = preg_match('/password|secret|token|credential|private.?key|apikey|hash/i', $column) || ($table === 'GlobalSetting' && $column === 'value' && preg_match('/password|secret|token|credential|apikey|privatekey/i', $settingRowKey)))
                            <td>
                                @if($module === 'countries' && $column === 'name')
                                    @php($countryFlag = trim((string) ($row->flag ?? '🌐')))
                                    @if(preg_match('/^(https?:\/\/|\/|data:image\/)/i', $countryFlag))<img class="country-flag-image" src="{{ $countryFlag }}" alt="">@else<span class="country-flag-emoji" aria-hidden="true">{{ $countryFlag }}</span>@endif
                                    {{ $value ?? '—' }}
                                @elseif($module === 'locations' && $column === 'countryId')
                                    @php($country = $countryLookup->get($value))
                                    @php($countryFlag = trim((string) ($country->flag ?? '🌐')))
                                    @if(preg_match('/^(https?:\/\/|\/|data:image\/)/i', $countryFlag))<img class="country-flag-image" src="{{ $countryFlag }}" alt="">@else<span class="country-flag-emoji" aria-hidden="true">{{ $countryFlag }}</span>@endif
                                    {{ $country->name ?? 'Unknown country' }}
                                @elseif($module === 'locations' && $column === 'regionId')
                                    {{ $regionLookup->get($value)->name ?? 'Unknown region' }}
                                @elseif(!$sensitive && strtolower($column) === 'id' && is_scalar($value) && strlen((string) $value) > 16)
                                    <span class="record-id-short" title="{{ $value }}">{{ substr((string) $value, 0, 8) }}…</span>
                                    <button type="button" class="copy-id" data-copy-id="{{ $value }}" aria-label="Copy full ID">Copy</button>
                                @else
                                    {{ $sensitive && $value !== null ? '••••••••' : (is_scalar($value) || $value === null ? (string) ($value ?? '—') : json_encode($value)) }}
                                @endif
                            </td>
                        @endforeach
                        @if($hasActions)
                            <td class="row-actions">
                                @if(count($editableFields))
                                    <a class="secondary" href="{{ route('admin.module', [$module, 'edit' => $rowKey]) }}#record-form">Edit</a>
                                    @if($module === 'offers-campaigns')<a class="secondary" href="{{ route('admin.module', [$module, 'analytics' => $rowKey]) }}#campaign-analytics">Analytics</a>@endif
                                    @if($module === 'roles-permissions')<a class="secondary" href="{{ route('admin.module', [$module, 'permissions' => $rowKey]) }}">Permissions</a>@endif
                                    @if($module === 'support-tickets')<a class="secondary" href="{{ route('admin.module', [$module, 'ticket' => $rowKey]) }}">Reply</a>@endif
                                    @if($module === 'email-templates')
                                        <form method="post" action="{{ route('admin.module.email-template-restore', $rowKey) }}" class="inline-form">@csrf<button class="secondary" type="submit">Restore</button></form>
                                        <form method="post" action="{{ route('admin.module.email-template-test', $rowKey) }}" class="inline-form">@csrf<input type="email" name="recipientEmail" placeholder="recipient email" required><button class="secondary" type="submit">Send test</button></form>
                                    @endif
                                    @php($destructiveLabel = in_array($module, ['countries', 'packages', 'proxy-servers', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'], true) ? (in_array($module, ['countries', 'feature-manager', 'notifications', 'offers-campaigns', 'coupon-codes'], true) ? 'Disable' : 'Archive') : 'Delete')
                                    @if($module === 'packages' && !DB::table('Subscription')->where('packageId', $rowKey)->exists())
                                        <form method="post" action="{{ route('admin.module.destroy', [$module, $rowKey]) }}" data-confirm-title="Delete package permanently?" data-confirm="This permanently deletes the package and its location links. This action cannot be undone." class="inline-form">@csrf @method('DELETE')<input type="hidden" name="permanent" value="1"><button class="danger" type="submit">Delete</button></form>
                                    @else
                                        <form method="post" action="{{ route('admin.module.destroy', [$module, $rowKey]) }}" data-confirm-title="{{ $destructiveLabel }} record?" data-confirm="{{ $destructiveLabel }} this record? It will no longer be active for users. Protected records cannot be permanently deleted." class="inline-form">@csrf @method('DELETE')<button class="danger" type="submit">{{ $destructiveLabel }}</button></form>
                                    @endif
                                @elseif($module === 'user-feedback')
                                    <form method="post" action="{{ route('admin.module.feedback-status', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="reviewed" value="1"><button class="secondary" type="submit">Mark reviewed</button></form>
                                    <form method="post" action="{{ route('admin.module.feedback-status', $rowKey) }}" class="inline-form">@csrf<input type="hidden" name="resolved" value="1"><button class="secondary" type="submit">Resolve</button></form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ max(1, count($columns) + ($hasActions ? 1 : 0) + ($canBulkSelect ? 1 : 0)) }}">No records found in this module.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
