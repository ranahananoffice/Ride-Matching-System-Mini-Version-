<?php
namespace App\Http\Resources\Route;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'startLocation' => $this?->startLocation,
            'endLocation'   => $this?->endLocation,
            'path'          => json_decode($this?->path),
        ];
    }
}
