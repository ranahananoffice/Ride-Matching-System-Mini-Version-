<?php
namespace App\Http\Resources\Route;

use Illuminate\Http\Request;
use App\Enums\ParcelStatusEnum;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'pickupLocation'  => $this?->pickupLocation,
            'dropoffLocation' => $this?->dropoffLocation,
            'path'            => json_decode($this?->path),
            'status'          => $this?->status,
        ];
    }
}
