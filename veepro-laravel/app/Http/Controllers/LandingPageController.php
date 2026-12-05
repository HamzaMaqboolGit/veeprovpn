<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class LandingPageController
{
    public function __invoke()
    {
        $settings = collect();
        $packages = collect();
        $locations = collect();
        $features = collect();
        $appearance = null;

        try {
            $settings = DB::table('GlobalSetting')->whereIn('key', [
                'applicationName', 'chromeWebStoreUrl', 'supportEmail', 'supportUrl',
                'facebookUrl', 'twitterUrl', 'privacyUrl', 'termsUrl',
                'logoUrl', 'lightLogoUrl', 'darkLogoUrl', 'faviconUrl', 'demoUrl',
            ])->pluck('value', 'key')->map(fn ($value) => json_decode((string) $value, true) ?? $value);

            $appearance = DB::table('AppearanceSetting')->where('published', true)->orderByDesc('updatedAt')->first();

            $packages = DB::table('Package as package')
                ->where('package.active', true)
                ->orderBy('package.displayOrder')
                ->get(['package.id', 'package.name', 'package.slug', 'package.description', 'package.monthlyPrice', 'package.yearlyPrice', 'package.currency', 'package.popular', 'package.bandwidthBytes', 'package.unlimitedBandwidth', 'package.deviceLimit'])
                ->map(function ($package) {
                    $package->features = DB::table('PackageFeature as link')->join('Feature as feature', 'feature.id', '=', 'link.featureId')->where('link.packageId', $package->id)->where('feature.enabled', true)->orderBy('feature.name')->pluck('feature.name');
                    return $package;
                });

            $locations = DB::table('Location as location')
                ->join('Country as country', 'country.id', '=', 'location.countryId')
                ->where('location.enabled', true)->where('country.enabled', true)
                ->orderBy('location.displayOrder')->orderBy('location.name')
                ->get(['location.id', 'location.name', 'location.city', 'location.code', 'country.name as countryName', 'country.code as countryCode', 'country.flag'])
                ->map(function ($location) {
                    $location->serverCount = DB::table('ProxyServer')->where('locationId', $location->id)->where('enabled', true)->count();
                    return $location;
                });

            $features = DB::table('Feature')->where('enabled', true)->orderBy('name')->get(['id', 'name', 'key']);
        } catch (\Throwable) {
            // The public page remains available when the catalog database is offline.
        }

        $storeUrl = $settings->get('chromeWebStoreUrl');
        $storeUrl = is_string($storeUrl) ? $storeUrl : null;
        $appName = $settings->get('applicationName') ?: 'VEEPRO VPN';
        if (strcasecmp(trim((string) $appName), 'VEEPRO VP') === 0) {
            $appName = 'VEEPRO VPN';
        }
        $appearanceTokens = $appearance ? (json_decode((string) $appearance->tokens, true) ?: []) : [];
        $initialTheme = in_array($appearanceTokens['theme'] ?? 'light', ['light', 'dark'], true) ? ($appearanceTokens['theme'] ?? 'light') : 'light';

        return view('welcome', compact('settings', 'packages', 'locations', 'features', 'storeUrl', 'appName', 'appearanceTokens', 'initialTheme'));
    }
}
