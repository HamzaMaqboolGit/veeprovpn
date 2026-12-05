@extends('layouts.admin', ['heading' => 'Account Settings', 'title' => 'VEEPRO — Account Settings'])
@section('content')
<section class="resource-page account-settings-page">
    <div class="toolbar module-heading"><div><span class="eyebrow">VEEPRO VPN / Administrator</span><h1>Account Settings</h1><p>Update your administrator profile and credentials securely.</p></div></div>
    <form id="account-settings-form" class="account-settings-form" method="post" action="{{ route('admin.account-settings.update') }}" data-account-settings-form>
        @csrf @method('PUT')
        @if($errors->any())<div class="settings-alert error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="account-settings-grid">
            <section class="settings-card admin-card account-settings-card">
                <div class="account-profile-head"><span class="account-avatar">{{ strtoupper(substr((string) $administrator->name, 0, 2) ?: 'VA') }}</span><div><h2>Profile information</h2><p>Your name and email are used for administrator notifications.</p></div></div>
                <div class="account-fields">
                    <label class="account-field">Full name<input name="name" value="{{ old('name', $administrator->name) }}" autocomplete="name" required @error('name') aria-invalid="true" @enderror>@error('name')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="account-field">Email address<input type="email" name="email" value="{{ old('email', $administrator->email) }}" autocomplete="email" required @error('email') aria-invalid="true" @enderror>@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
                </div>
            </section>
            <section class="settings-card admin-card account-settings-card">
                <div class="account-card-heading"><h2>Change password</h2><p>Leave these fields blank to keep your current password.</p></div>
                <div class="account-fields">
                    <label class="account-field">Current password<div class="account-password-field"><input type="password" name="currentPassword" autocomplete="current-password" data-account-password="currentPassword" @error('currentPassword') aria-invalid="true" @enderror><button type="button" class="account-password-toggle" data-account-password-toggle="currentPassword" aria-label="Show current password"><x-admin.icon name="eye" size="17" /></button></div>@error('currentPassword')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="account-field">New password<div class="account-password-field"><input type="password" name="newPassword" minlength="12" autocomplete="new-password" data-account-password="newPassword" @error('newPassword') aria-invalid="true" @enderror><button type="button" class="account-password-toggle" data-account-password-toggle="newPassword" aria-label="Show new password"><x-admin.icon name="eye" size="17" /></button></div>@error('newPassword')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="account-field">Confirm new password<div class="account-password-field"><input type="password" name="newPassword_confirmation" minlength="12" autocomplete="new-password" data-account-password="newPassword_confirmation"><button type="button" class="account-password-toggle" data-account-password-toggle="newPassword_confirmation" aria-label="Show confirmation password"><x-admin.icon name="eye" size="17" /></button></div></label>
                </div>
            </section>
        </div>
        <div class="account-settings-actions"><a class="secondary" href="{{ route('admin.dashboard') }}">Cancel</a><button class="primary" type="submit" data-account-save>Save changes</button></div>
    </form>
</section>
@endsection
