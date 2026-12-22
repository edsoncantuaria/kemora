<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PropertyPhotoService
{
    public function store(Property $property, UploadedFile $file): void
    {
        $path = $file->getRealPath();
        $bytes = is_string($path) && is_readable($path) ? file_get_contents($path) : false;

        if (! is_string($bytes) || $bytes === '') {
            return;
        }

        $ext = match (true) {
            str_starts_with($bytes, "\xFF\xD8\xFF") => 'jpg',
            str_starts_with($bytes, "\x89PNG\r\n\x1A\n") => 'png',
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => 'webp',
            default => null,
        };

        if ($ext === null) {
            return;
        }

        $this->remove($property);

        $storagePath = 'property-photos/'.$property->id.'.'.$ext;
        Storage::disk('local')->put($storagePath, $bytes);
        $property->update(['photo_path' => $storagePath]);
    }

    public function remove(Property $property): void
    {
        if ($property->photo_path !== null && $property->photo_path !== '') {
            Storage::disk('local')->delete($property->photo_path);
        }

        if ($property->photo_path !== null) {
            $property->update(['photo_path' => null]);
        }
    }

    public function mimeFor(?string $path): string
    {
        return match (pathinfo((string) $path, PATHINFO_EXTENSION)) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
