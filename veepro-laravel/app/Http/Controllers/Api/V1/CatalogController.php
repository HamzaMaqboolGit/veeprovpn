<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Package;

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
        return response()->json($request->hasAny(['search', 'limit', 'page']) ? [
            'items' => $items,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => (int) ceil($total / $limit),
        ] : $items);
    }

    public function countries(): JsonResponse
    {
        return response()->json(DB::table('Country')->where('enabled', true)->orderBy('name')->get(['id', 'code', 'name', 'flag']));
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
        $locations = DB::table('Location as location')
            ->join('Country as country', 'country.id', '=', 'location.countryId')
            ->leftJoin('Region as region', 'region.id', '=', 'location.regionId')
            ->where('location.enabled', true)
            ->where('country.enabled', true)
            ->orderBy('location.displayOrder')
            ->get([
                'location.id', 'location.name', 'location.city', 'location.code',
                'location.countryId', 'location.regionId', 'country.code as countryCode',
                'country.name as countryName', 'country.flag', 'region.name as regionName',
            ])->map(function ($location) use ($favoriteIds) {
                $location->isFavorite = isset($favoriteIds[$location->id]);
                return $location;
            });
        return response()->json($locations);
    }

    public function adminLocations(): JsonResponse { return response()->json(DB::table('Location')->orderBy('displayOrder')->get()); }

    public function createPackage(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:191'], 'slug' => ['required', 'alpha_dash', 'max:191'], 'description' => ['nullable', 'string'], 'monthlyPrice' => ['required', 'numeric', 'min:0'], 'yearlyPrice' => ['required', 'numeric', 'min:0'], 'currency' => ['nullable', 'string', 'size:3'], 'bandwidthBytes' => ['nullable', 'integer', 'min:0'], 'unlimitedBandwidth' => ['boolean'], 'deviceLimit' => ['nullable', 'integer', 'min:1'], 'active' => ['boolean'], 'popular' => ['boolean'], 'displayOrder' => ['integer']]);
        $id = (string) Str::uuid(); DB::table('Package')->insert(array_merge(['id' => $id, 'currency' => 'USD', 'unlimitedBandwidth' => false, 'active' => true, 'popular' => false, 'displayOrder' => 0], $data));
        return response()->json(DB::table('Package')->where('id', $id)->first(), 201);
    }

    public function updatePackage(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:191'], 'slug' => ['sometimes', 'alpha_dash', 'max:191'], 'description' => ['nullable', 'string'], 'monthlyPrice' => ['sometimes', 'numeric', 'min:0'], 'yearlyPrice' => ['sometimes', 'numeric', 'min:0'], 'currency' => ['sometimes', 'string', 'size:3'], 'bandwidthBytes' => ['nullable', 'integer', 'min:0'], 'unlimitedBandwidth' => ['boolean'], 'deviceLimit' => ['nullable', 'integer', 'min:1'], 'active' => ['boolean'], 'popular' => ['boolean'], 'displayOrder' => ['integer']]);
        abort_unless(DB::table('Package')->where('id', $id)->exists(), 404); DB::table('Package')->where('id', $id)->update($data);
        return response()->json(DB::table('Package')->where('id', $id)->first());
    }

    public function archivePackage(string $id): JsonResponse { abort_unless(DB::table('Package')->where('id', $id)->exists(), 404); DB::table('Package')->where('id', $id)->update(['active' => false]); return response()->json(['id' => $id, 'active' => false]); }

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
        DB::table('Package')->insert($copy);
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
        $data = $request->validate(['name' => ['required', 'string', 'max:191'], 'city' => ['required', 'string', 'max:191'], 'code' => ['required', 'string', 'max:191'], 'countryId' => ['required', 'string'], 'regionId' => ['required', 'string'], 'enabled' => ['boolean'], 'displayOrder' => ['integer']]);
        $id = (string) Str::uuid(); DB::table('Location')->insert(array_merge(['id' => $id, 'enabled' => true, 'displayOrder' => 0], $data)); return response()->json(DB::table('Location')->where('id', $id)->first(), 201);
    }

    public function updateLocation(Request $request, string $id): JsonResponse { $data = $request->validate(['name' => ['sometimes', 'string', 'max:191'], 'city' => ['sometimes', 'string', 'max:191'], 'code' => ['sometimes', 'string', 'max:191'], 'countryId' => ['sometimes', 'string'], 'regionId' => ['sometimes', 'string'], 'enabled' => ['boolean'], 'displayOrder' => ['integer']]); abort_unless(DB::table('Location')->where('id', $id)->exists(), 404); DB::table('Location')->where('id', $id)->update($data); return response()->json(DB::table('Location')->where('id', $id)->first()); }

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
