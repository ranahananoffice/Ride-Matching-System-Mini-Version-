<?php
namespace App\Http\Controllers\Api\Route;

use App\Http\Controllers\Controller;
use App\Http\Requests\Route\ParcelRequest;
use App\Http\Requests\Route\RouteRequest;
use App\Http\Resources\Route\ParcelResource;
use App\Http\Resources\Route\RouteResource;
use App\Models\Parcel;
use App\Models\Route;
use App\Repositories\Interfaces\Route\RouteInterface;
use App\Services\DistanceMatrixService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RouteController extends Controller
{

    /**
     * RouteController constructor.
     *
     * @param RouteInterface $routeRepository
     */
    public function __construct(protected RouteInterface $routeRepository)
    {}

    /**
     * Create a new route.
     *
     * @param RouteRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createRoute(RouteRequest $request)
    {
        try {
            $route = $this->routeRepository->createRoute($request);
            return response()->json([
                'status' => true,
                'data'   => new RouteResource($route),
            ], JsonResponse::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status'  => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Create a new parcel.
     *
     * @param ParcelRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createParcel(ParcelRequest $request)
    {
        try {
            $parcel = $this->routeRepository->createParcel($request);
            return response()->json([
                'status' => true,
                'data'   => new ParcelResource($parcel),
            ], JsonResponse::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status'  => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Match parcels to routes.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function matchParcelsToRoutes(Request $request)
    {
        try {
            $response = $this->routeRepository->matchParcelsToRoutes($request);
            return response()->json([
                'status' => true,
                'data'   => $response,
            ], JsonResponse::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'response' => [
                    'status'  => false,
                    'message' => $e->getMessage(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

}
