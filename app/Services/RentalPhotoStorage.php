<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

class RentalPhotoStorage
{
    /**
     * Process and privately store uploaded images before their database transaction.
     *
     * @param  array<int, UploadedFile>  $uploads
     * @return array<int, string>
     */
    public function prepare(array $uploads): array
    {
        $paths = [];
        $directory = 'collateral/'.now()->format('Y/m');
        $manager = new ImageManager(new Driver);

        try {
            foreach ($uploads as $upload) {
                $image = $manager->decodePath($upload->getRealPath())
                    ->orient()
                    ->scaleDown(width: 1600, height: 1600);
                $encoded = $image->encode(new JpegEncoder(quality: 80, strip: true))->toString();
                $path = $directory.'/'.Str::random(40).'.jpg';

                if (! Storage::disk('private')->put($path, $encoded)) {
                    throw new RuntimeException('Foto jaminan gagal disimpan ke penyimpanan privat.');
                }

                $paths[] = $path;
            }
        } catch (Throwable $exception) {
            $this->delete($paths);
            throw $exception;
        }

        return $paths;
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function delete(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('private')->delete($path);
        }
    }
}
