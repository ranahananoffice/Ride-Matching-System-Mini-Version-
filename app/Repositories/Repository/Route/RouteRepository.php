<?php
namespace App\Repositories\Repository\Route;

use App\Enums\ParcelStatusEnum;
use App\Enums\RouteStatusEnum;
use App\Enums\UserTypeEnum;
use App\Models\Parcel;
use App\Models\Route;
use App\Models\User;
use App\Repositories\Interfaces\Route\RouteInterface;
use App\Services\DistanceMatrixService;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RouteRepository implements RouteInterface
{
    /**
     * Create a new route.
     *
     * @param mixed $request
     * @return void
     * @throws \Exception
     */
    public function createRoute($request)
    {
        try {
            DB::beginTransaction();
            $authUser = auth()->user();

            if ($authUser && $authUser->role !== UserTypeEnum::DRIVER) {
                throw new \Exception('Only drivers can create routes.');
            }

            $checkRoute = Route::where('userId', $authUser->id)
                ->where('status', RouteStatusEnum::ACTIVE)
                ->first();
            if ($checkRoute) {
                throw new \Exception('You have an active route. Please end the current route before creating a new one.');
            }
            $route = Route::create([
                'userId'        => $authUser->id,
                'startLocation' => $request->startLocation,
                'endLocation'   => $request->endLocation,
                'path'          => json_encode($request->path),
            ]);

            DB::commit();

            return $route;

        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Create a new parcel.
     *
     * @param mixed $request
     * @return void
     * @throws \Exception
     */
    public function createParcel($request)
    {
        try {
            DB::beginTransaction();
            $authUser = auth()->user();

            if ($authUser && $authUser->role !== UserTypeEnum::RIDER) {
                throw new \Exception('Only riders can create parcels.');
            }

            $parcel = Parcel::create([
                'userId'          => $authUser->id,
                'pickupLocation'  => $request->pickupLocation,
                'dropoffLocation' => $request->dropoffLocation,
                'path'            => json_encode($request->path),
                'status'          => ParcelStatusEnum::PENDING,
            ]);

            DB::commit();

            return $parcel;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Match parcels to routes.
     *
     * @param mixed $request
     * @return void
     * @throws \Exception
     */
    public function matchParcelsToRoutes($request)
    {
        try {
            $threshold = 16; // in kilometers nearby distance
            $cacheKey  = "parcel_matches_{$request->id}_threshold_{$threshold}";

            // Check cache
            if (! $request->has('nocache') && Cache::has($cacheKey)) {
                return Cache::get($cacheKey);
            }

            $parcel = Parcel::where('id', $request->id)->first();
            if (! $parcel) {
                throw new \Exception('Parcel not found.');
            }
            $routes = Route::all();

            $parcelData = [
                'path' => json_decode($parcel->path, true),
            ];

            $matchedRoutes = [];

            foreach ($routes as $route) {
                $routeData = [
                    'id'   => $route->id,
                    'path' => json_decode($route->path, true),
                ];

                $result = $this->matchParcelToRoute($parcelData, $routeData, $threshold);

                if ($result['matched']) {
                    $matchedRoutes[] = [
                        'routeId'       => $route->id,
                        'startLocation' => $route->startLocation,
                        'endLocation'   => $route->endLocation,
                        'pickupPoint'   => $result['pickupPoint'],
                        'dropoffPoint'  => $result['dropoffPoint'],
                    ];
                }
            }

            $response = [
                'status'   => true,
                'parcelId' => $parcel->id,
                'matches'  => $matchedRoutes,
            ];

            Cache::put($cacheKey, $response, now()->addMinutes(10));

            return $response;
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Match a parcel to a route based on proximity and order.
     *
     * @param array $parcel
     * @param array $route
     * @param int   $threshold
     * @return array
     */
    public function matchParcelToRoute($parcel, $route, $threshold)
    {
        $pickup    = $parcel['path'][0];
        $dropoff   = $parcel['path'][1];
        $routePath = $route['path'];

        $pickupIndex  = null;
        $dropoffIndex = null;

        foreach ($routePath as $index => $point) {
            $distanceService = new DistanceMatrixService();

            $distanceToPickup = $distanceService->calculatedDistance(
                [$point['lat'], $point['lng']],
                [$pickup['lat'], $pickup['lng']],
                'km'
            );

            if ($distanceToPickup <= $threshold && $pickupIndex === null) {
                $pickupIndex = $index;
                $pickupMatch = [
                    'lat' => $point['lat'],
                    'lng' => $point['lng'],
                ];
            }

            $distanceToDropoff = $distanceService->calculatedDistance(
                [$point['lat'], $point['lng']],
                [$dropoff['lat'], $dropoff['lng']],
                'km'
            );

            if ($distanceToDropoff <= $threshold && $dropoffIndex === null) {
                $dropoffIndex = $index;
                $dropoffMatch = [
                    'lat' => $point['lat'],
                    'lng' => $point['lng'],
                ];
            }
        }

        if ($pickupIndex !== null && $dropoffIndex !== null && $pickupIndex < $dropoffIndex) {
            return [
                'matched'      => true,
                'pickupPoint'  => $pickupMatch,
                'dropoffPoint' => $dropoffMatch,
            ];
        }

        return ['matched' => false];
    }
}
