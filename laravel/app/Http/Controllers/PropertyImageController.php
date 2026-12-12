<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Support\PropertyImagePaths;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * سرو تصاویر ملک از دیسک خصوصی با بررسی دسترسی آژانس و مالکیت ملک.
 */
class PropertyImageController extends Controller
{
    public function show(Property $property, PropertyImage $image): BinaryFileResponse
    {
        $this->authorize('view', $property);

        return $this->serve($property, $image, $image->path);
    }

    public function thumb(Property $property, PropertyImage $image): BinaryFileResponse
    {
        $this->authorize('view', $property);

        return $this->serve($property, $image, $image->thumb_path);
    }

    private function serve(Property $property, PropertyImage $image, string $path): BinaryFileResponse
    {
        abort_unless((int) $image->property_id === (int) $property->id, 404);
        abort_unless((int) $image->agency_id === (int) $property->agency_id, 404);

        $disk = Storage::disk(PropertyImagePaths::DISK);
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
