<?php
namespace App\Services;

class DistanceMatrixService
{
    public function calculatedDistance($origin, $destination, $unit)
    {
        try {
            list($originLat, $originLng) = is_array($origin) ? $origin : explode(',', $origin);
            list($destLat, $destLng)     = is_array($destination) ? $destination : explode(',', $destination);

            // Convert parsed latitude and longitude to float before passing to deg2rad
            $originLatRad = deg2rad((float) $originLat);
            $originLngRad = deg2rad((float) $originLng);
            $destLatRad   = deg2rad((float) $destLat);
            $destLngRad   = deg2rad((float) $destLng);

            // Differences in coordinates
            $dlat = $destLatRad - $originLatRad;
            $dlon = $destLngRad - $originLngRad;

            // Earth radius in miles
            $earthRadiusMiles = 3959;

            // Haversine formula
            $a        = sin($dlat / 2) ** 2 + cos($originLatRad) * cos($destLatRad) * sin($dlon / 2) ** 2;
            $c        = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distance = $earthRadiusMiles * $c;

            // Convert distance to kilometers
            if ($unit == 'km') {
                $distance *= 1.60934; // 1 mile = 1.60934 kilometers
            }

            return $distance;
        } catch (\Exception $e) {
            return 'Error: ' . $e->getMessage();
        }
    }
}
