<?php

namespace App\Models;

class Package extends VeeproModel
{
    protected $table = 'Package';

    protected function casts(): array
    {
        return [
            'monthlyPrice' => 'decimal:2',
            'yearlyPrice' => 'decimal:2',
            'bandwidthBytes' => 'integer',
            'unlimitedBandwidth' => 'boolean',
            'deviceLimit' => 'integer',
            'active' => 'boolean',
            'popular' => 'boolean',
        ];
    }

    public function features() { return $this->belongsToMany(Feature::class, 'PackageFeature', 'packageId', 'featureId'); }
    public function locations() { return $this->belongsToMany(Location::class, 'PackageLocation', 'packageId', 'locationId'); }
    public function servers() { return $this->belongsToMany(ProxyServer::class, 'PackageServer', 'packageId', 'serverId'); }
    public function subscriptions() { return $this->hasMany(Subscription::class, 'packageId', 'id'); }
    public function usageQuotas() { return $this->hasMany(UsageQuota::class, 'packageId', 'id'); }
    public function campaigns() { return $this->hasMany(Campaign::class, 'packageId', 'id'); }
}
