<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidPropertyImageException;
use App\Http\Requests\UploadPropertyImageRequest;
use App\Services\PropertyImageProcessor;
use App\Support\PropertyImagePaths;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * آپلود موقت تصاویر پیش از ذخیرهٔ فرم ملک.
 *
 * فایل‌ها در پوشهٔ موقت همان کاربر نگه‌داری می‌شوند و توکن آن‌ها فقط در
 * نشست همان کاربر است؛ هیچ مسیر یا شناسه‌ای از بدنهٔ درخواست پذیرفته نمی‌شود.
 */
class PropertyImagePendingController extends Controller
{
    public function __construct(private readonly PropertyImageProcessor $processor)
    {
    }

    public function store(UploadPropertyImageRequest $request): JsonResponse
    {
        $session = $request->session();
        $pending = $session->get('property_image_pending', []);
        $disk = Storage::disk(PropertyImagePaths::DISK);

        foreach ($pending as $token => $entry) {
            if (! is_array($entry) || ! $disk->exists($entry['directory'].'/main.webp')) {
                unset($pending[$token]);
            }
        }

        if (count($pending) >= PropertyImageProcessor::MAX_PER_PROPERTY) {
            return response()->json(['message' => 'حداکثر ۱۰ تصویر برای هر ملک مجاز است.'], 422);
        }

        try {
            $variants = $this->processor->variants((string) $request->file('image')->getRealPath());
        } catch (InvalidPropertyImageException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $token = PropertyImagePaths::pendingToken();
        $directory = PropertyImagePaths::pendingDirectory((int) $request->user()->id, $token);

        $disk->put($directory.'/main.webp', $variants['main']);
        $disk->put($directory.'/thumb.webp', $variants['thumb']);

        $pending[$token] = [
            'directory' => $directory,
            'width' => $variants['width'],
            'height' => $variants['height'],
            'size' => $variants['size'],
        ];

        $session->put('property_image_pending', $pending);

        return response()->json([
            'token' => $token,
            'preview_url' => route('properties.images.pending.show', ['token' => $token]),
            'delete_url' => route('properties.images.pending.destroy', ['token' => $token]),
            'width' => $variants['width'],
            'height' => $variants['height'],
        ]);
    }

    public function show(Request $request, string $token): BinaryFileResponse
    {
        $entry = $request->session()->get('property_image_pending.'.$token);
        abort_unless(is_array($entry), 404);

        $path = $entry['directory'].'/main.webp';
        $disk = Storage::disk(PropertyImagePaths::DISK);
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function destroy(Request $request, string $token): JsonResponse
    {
        $pending = $request->session()->get('property_image_pending', []);
        $entry = $pending[$token] ?? null;
        abort_unless(is_array($entry), 404);

        Storage::disk(PropertyImagePaths::DISK)->deleteDirectory($entry['directory']);

        unset($pending[$token]);
        $request->session()->put('property_image_pending', $pending);

        return response()->json(['deleted' => true]);
    }
}
