<?php

namespace App\Repositories\Interfaces\Route;

interface RouteInterface
{
    /**
     * Create a new route.
     *
     * @param mixed $request
     * @return void
     */
    public function createRoute($request);


    /**
     * Create a new parcel.
     *
     * @param mixed $request
     * @return void
     */
    public function createParcel($request);

    /**
     * Match parcels to routes.
     *
     * @param mixed $request
     * @return void
     */
    public function matchParcelsToRoutes($request);
}
