<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Package;
use App\Models\Location;

class CatalogController
{
    public function packages(Request $request): JsonResponse
    {
        $query = Package::query()->when($request->query('includeArchived') !== 'true', fn ($builder) => $builder->where('active', true))->orderBy('displayOrder');
        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        $limit = min(250, max(1, (int) $request->query('limit', 250)));
        $page = max(1, (int) $request->query('page', 1));
        $total = (clone $query)->count();
        $items = $query->with(['features', 'locations', 'servers'])->offset(($page - 1) * $limit)->limit($limit)->get()->map(function (Package $package): array {
            $record = $package->toArray();
            $record['features'] = $package->features->where('enabled', true)->map(fn ($feature): array => [
                'feature' => ['key' => $feature->key, 'name' => $feature->name],
            ])->values()->all();
            $record['locations'] = $package->locations->map(fn ($location): array => [
                'location' => ['id' => $location->id, 'name' => $location->name, 'city' => $location->city, 'code' => $location->code],
            ])->values()->all();
            $record['servers'] = $package->servers->map(fn ($server): array => [
                'server' => ['id' => $server->id, 'name' => $server->name, 'hostname' => $server->hostname, 'port' => $server->port, 'protocol' => $server->protocol],
            ])->values()->all();
            return $record;
        });
        return response()->json($request->hasAny(['search', 'limit', 'page', 'includeArchived']) ? [
            'items' => $items,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => (int) ceil($total / $limit),
        ] : $items);
    }

    public function countries(): JsonResponse
    {
        return response()->json(DB::table('Country')->where('enabled', true)->orderBy('name')->get(['id', 'code', 'name', 'flag'])->map(function ($country) {
            $country->flag = $this->resolveCountryFlag($country->code, $country->flag);
            $country->resolvedFlag = $country->flag;
            return $country;
        }));
    }

    public function regions(Request $request): JsonResponse
    {
        $query = DB::table('Region')->orderBy('name');
        if ($countryId = $request->query('countryId')) $query->where('countryId', $countryId);
        return response()->json($query->get(['id', 'name', 'countryId']));
    }

    public function locations(): JsonResponse
    {
        $userId = Auth::guard('sanctum')->user()?->id;
        $favoriteIds = $userId === null
            ? []
            : DB::table('FavoriteLocation')->where('userId', $userId)->pluck('locationId')->flip()->all();
        $countryLocationCounts = DB::table('Location')
            ->where('enabled', true)
            ->select('countryId', DB::raw('COUNT(*) as locationCount'))
            ->groupBy('countryId')
            ->pluck('locationCount', 'countryId');
        $locations = DB::table('Location as location')
            ->join('Country as country', 'country.id', '=', 'location.countryId')
            ->leftJoin('Region as region', 'region.id', '=', 'location.regionId')
            ->where('location.enabled', true)
            ->orderBy('location.displayOrder')
            ->get([
                'location.id', 'location.name', 'location.city', 'location.code', 'location.enabled',
            'location.countryId', 'location.regionId', 'country.code as countryCode',
                'country.name as countryName', 'country.flag', 'region.name as regionName',
        ])->map(function ($location) use ($favoriteIds, $countryLocationCounts) {
                $location->flag = $this->resolveCountryFlag($location->countryCode, $location->flag);
                $location->resolvedFlag = $location->flag;
                $location->country = (object) [
                    'id' => $location->countryId,
                    'code' => $location->countryCode,
                    'name' => $location->countryName,
                    'flag' => $location->flag,
                ];
                $location->region = $location->regionName === null ? null : (object) [
                    'id' => $location->regionId,
                    'name' => $location->regionName,
                ];
                $location->countryLocationCount = (int) ($countryLocationCounts[$location->countryId] ?? 0);
            $location->healthyServerCount = DB::table('ProxyServer as server')
                ->join('ServerHealth as health', 'health.serverId', '=', 'server.id')
                ->where('server.locationId', $location->id)
                ->where('server.enabled', true)
                ->where('server.maintenance', false)
                ->whereRaw('health.checkedAt = (select max(h2.checkedAt) from ServerHealth h2 where h2.serverId = server.id)')
                ->whereRaw('lower(health.status) = ?', ['healthy'])
                ->count();
                $location->isFavorite = isset($favoriteIds[$location->id]);
                return $location;
            });
        return response()->json($locations);
    }

    private function resolveCountryFlag(?string $code, mixed $storedFlag): string
    {
        $stored = trim((string) ($storedFlag ?? ''));
        if ($stored !== '') {
            if (str_starts_with($stored, '/storage/')) return url($stored);
            if (str_starts_with($stored, 'storage/')) return url('/'.$stored);
            return $stored;
        }
        $normalized = strtoupper(trim((string) $code));
        if (!preg_match('/^[A-Z]{2}$/', $normalized)) return '🌐';
        return implode('', array_map(static fn (string $letter): string => mb_chr(127397 + ord($letter)), str_split($normalized)));
    }

    public function adminLocations(): JsonResponse
    {
        $locations = Location::with(['country', 'region', 'packages'])->orderBy('displayOrder')->get();
        return response()->json($locations->map(function (Location $location): array {
            $serverIds = DB::table('ProxyServer')->where('locationId', $location->id)->pluck('id')->all();
            $healthy = DB::table('ProxyServer as server')
                ->join('ServerHealth as health', 'health.serverId', '=', 'server.id')
                ->where('server.locationId', $location->id)
                ->where('server.enabled', true)
                ->where('server.maintenance', false)
                ->whereRaw('health.checkedAt = (select max(h2.checkedAt) from ServerHealth h2 where h2.serverId = server.id)')
                ->whereRaw('lower(health.status) = ?', ['healthy'])
                ->exists();
            $record = $location->toArray();
            $record['serverIds'] = $serverIds;
            $record['availability'] = !$location->enabled || !$location->country?->enabled
                ? 'Disabled'
                : ($serverIds === [] ? 'No server assigned' : ($healthy ? 'Available' : 'Offline'));
            return $record;
        }));
    }

    public function createPackage(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:191'], 'slug' => ['required', 'alpha_dash', 'max:191'], 'description' => ['nullable', 'string'], 'monthlyPrice' => ['required', 'numeric', 'min:0'], 'yearlyPrice' => ['required', 'numeric', 'min:0'], 'currency' => ['nullable', 'string', 'size:3'], 'bandwidthBytes' => ['nullable', 'integer', 'min:0'], 'unlimitedBandwidth' => ['boolean'], 'deviceLimit' => ['nullable', 'integer', 'min:1'], 'active' => ['boolean'], 'popular' => ['boolean'], 'displayOrder' => ['integer'], 'stripeProductId' => ['nullable', 'string', 'max:191'], 'stripeMonthlyPriceId' => ['nullable', 'string', 'max:191'], 'stripeYearlyPriceId' => ['nullable', 'string', 'max:191']]);
        $id = (string) Str::uuid(); DB::table('Package')->insert(array_merge(['id' => $id, 'currency' => 'USD', 'unlimitedBandwidth' => false, 'active' => true, 'popular' => false, 'displayOrder' => 0], $data));
        return response()->json(DB::table('Package')->where('id', $id)->first(), 201);
    }

    public function updatePackage(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:191'], 'slug' => ['sometimes', 'alpha_dash', 'max:191'], 'description' => ['nullable', 'string'], 'monthlyPrice' => ['sometimes', 'numeric', 'min:0'], 'yearlyPrice' => ['sometimes', 'numeric', 'min:0'], 'currency' => ['sometimes', 'string', 'size:3'], 'bandwidthBytes' => ['nullable', 'integer', 'min:0'], 'unlimitedBandwidth' => ['boolean'], 'deviceLimit' => ['nullable', 'integer', 'min:1'], 'active' => ['boolean'], 'popular' => ['boolean'], 'displayOrder' => ['integer'], 'stripeProductId' => ['nullable', 'string', 'max:191'], 'stripeMonthlyPriceId' => ['nullable', 'string', 'max:191'], 'stripeYearlyPriceId' => ['nullable', 'string', 'max:191']]);
        abort_unless(DB::table('Package')->where('id', $id)->exists(), 404); DB::table('Package')->where('id', $id)->update($data);
        return response()->json(DB::table('Package')->where('id', $id)->first());
    }

    public function archivePackage(string $id): JsonResponse
    {
        abort_unless(DB::table('Package')->where('id', $id)->exists(), 404);
        abort_if(DB::table('Subscription')->where('packageId', $id)->whereIn('status', ['ACTIVE', 'TRIALING'])->exists(), 400, 'Package is assigned to active subscriptions and cannot be deleted');
        $defaultPackageValue = DB::table('GlobalSetting')->where('key', 'defaultFreePackageId')->value('value');
        $defaultPackageId = json_decode((string) $defaultPackageValue, true);
        $defaultPackageId = json_last_error() === JSON_ERROR_NONE ? $defaultPackageId : $defaultPackageValue;
        abort_if((string) $defaultPackageId === $id, 400, 'Default free package must be changed before deletion');
        DB::table('Package')->where('id', $id)->update(['active' => false]);
        return response()->json(DB::table('Package')->where('id', $id)->first());
    }

    public function duplicatePackage(string $id): JsonResponse
    {
        $source = DB::table('Package')->where('id', $id)->first();
        abort_unless($source, 404);

        $newId = (string) Str::uuid();
        $copy = [
            'id' => $newId,
            'name' => $source->name.' copy',
            'slug' => $source->slug.'-copy-'.substr(str_replace('-', '', $newId), 0, 8),
            'description' => $source->description,
            'monthlyPrice' => $source->monthlyPrice,
            'yearlyPrice' => $source->yearlyPrice,
            'currency' => $source->currency,
            'bandwidthBytes' => $source->bandwidthBytes,
            'unlimitedBandwidth' => $source->unlimitedBandwidth,
            'deviceLimit' => $source->deviceLimit,
            'active' => false,
            'popular' => false,
            'displayOrder' => $source->displayOrder,
        ];
        DB::transaction(function () use ($copy, $id, $newId): void {
            DB::table('Package')->insert($copy);
            foreach (['PackageFeature' => 'featureId', 'PackageLocation' => 'locationId', 'PackageServer' => 'serverId'] as $pivot => $relatedKey) {
                $rows = DB::table($pivot)->where('packageId', $id)->pluck($relatedKey)->all();
                if ($rows !== []) {
                    DB::table($pivot)->insert(array_map(fn (string $relatedId): array => ['packageId' => $newId, $relatedKey => $relatedId], $rows));
                }
            }
        });
        return response()->json(DB::table('Package')->where('id', $newId)->first(), 201);
    }

    public function setPackageActive(string $id, bool $active): JsonResponse
    {
        abort_unless(DB::table('Package')->where('id', $id)->exists(), 404);
        DB::table('Package')->where('id', $id)->update(['active' => $active]);
        return response()->json(['id' => $id, 'active' => $active]);
    }

    public function createLocation(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:191'], 'city' => ['required', 'string', 'max:191'], 'code' => ['required', 'string', 'max:191'], 'countryId' => ['required', 'string'], 'regionId' => ['required', 'string'], 'enabled' => ['boolean'], 'displayOrder' => ['integer'], 'packageIds' => ['sometimes', 'array'], 'packageIds.*' => ['string'], 'serverIds' => ['sometimes', 'array'], 'serverIds.*' => ['string']]);
        $data['name'] = trim($data['name']);
        $data['city'] = trim($data['city']);
        $data['code'] = strtoupper(trim($data['code']));
        $packageIds = array_values(array_unique($data['packageIds'] ?? []));
        $serverIds = array_values(array_unique($data['serverIds'] ?? []));
        unset($data['packageIds'], $data['serverIds']);
        $this->validateLocationRelations($data['countryId'], $data['regionId'], $packageIds, $serverIds);
        $id = (string) Str::uuid();
        DB::transaction(function () use ($id, $data, $packageIds, $serverIds): void {
            DB::table('Location')->insert(array_merge(['id' => $id, 'enabled' => true, 'displayOrder' => 0], $data));
            if ($packageIds !== []) DB::table('PackageLocation')->insert(array_map(fn (string $packageId): array => ['packageId' => $packageId, 'locationId' => $id], $packageIds));
            if ($serverIds !== []) DB::table('ProxyServer')->whereIn('id', $serverIds)->update(['locationId' => $id]);
        });
        return response()->json(DB::table('Location')->where('id', $id)->first(), 201);
    }

    public function updateLocation(Request $request, string $id): JsonResponse
    {
        $current = DB::table('Location')->where('id', $id)->first();
        abort_unless($current, 404);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:191'], 'city' => ['sometimes', 'string', 'max:191'], 'code' => ['sometimes', 'string', 'max:191'], 'countryId' => ['sometimes', 'string'], 'regionId' => ['sometimes', 'string'], 'enabled' => ['boolean'], 'displayOrder' => ['integer'], 'packageIds' => ['sometimes', 'array'], 'packageIds.*' => ['string'], 'serverIds' => ['sometimes', 'array'], 'serverIds.*' => ['string']]);
        foreach (['name', 'city'] as $field) if (array_key_exists($field, $data)) $data[$field] = trim((string) $data[$field]);
        if (array_key_exists('code', $data)) $data['code'] = strtoupper(trim((string) $data['code']));
        $hasPackageIds = array_key_exists('packageIds', $data);
        $packageIds = array_values(array_unique($data['packageIds'] ?? []));
        $serverIds = array_values(array_unique($data['serverIds'] ?? []));
        $countryId = $data['countryId'] ?? $current->countryId;
        $regionId = $data['regionId'] ?? $current->regionId;
        unset($data['packageIds'], $data['serverIds']);
        $this->validateLocationRelations($countryId, $regionId, $packageIds, $serverIds);
        DB::transaction(function () use ($id, $data, $packageIds, $serverIds, $hasPackageIds): void {
            if ($data !== []) DB::table('Location')->where('id', $id)->update($data);
            if ($hasPackageIds) {
                DB::table('PackageLocation')->where('locationId', $id)->delete();
                if ($packageIds !== []) DB::table('PackageLocation')->insert(array_map(fn (string $packageId): array => ['packageId' => $packageId, 'locationId' => $id], $packageIds));
            }
            if ($serverIds !== []) DB::table('ProxyServer')->whereIn('id', $serverIds)->update(['locationId' => $id]);
        });
        return response()->json(DB::table('Location')->where('id', $id)->first());
    }

    private function validateLocationRelations(string $countryId, string $regionId, array $packageIds, array $serverIds): void
    {
        abort_unless(DB::table('Country')->where('id', $countryId)->exists(), 400, 'Country: select an existing country');
        abort_unless(DB::table('Region')->where('id', $regionId)->where('countryId', $countryId)->exists(), 400, 'Region: select a region for the selected country');
        if ($packageIds !== []) abort_unless(DB::table('Package')->whereIn('id', $packageIds)->count() === count($packageIds), 400, 'Choose existing package records');
        if ($serverIds !== []) abort_unless(DB::table('ProxyServer')->whereIn('id', $serverIds)->count() === count($serverIds), 400, 'Choose existing proxy server records');
    }

    public function archiveLocation(string $id): JsonResponse { abort_unless(DB::table('Location')->where('id', $id)->exists(), 404); DB::table('Location')->where('id', $id)->update(['enabled' => false]); return response()->json(['id' => $id, 'enabled' => false]); }

    public function deleteLocation(string $id): JsonResponse
    {
        abort_unless(DB::table('Location')->where('id', $id)->exists(), 404);
        try {
            DB::table('Location')->where('id', $id)->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'Reassign dependent proxy servers before deleting this location.'], 409);
        }
        return response()->json(['id' => $id]);
    }
}
