<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BrokerPhotoStorage
{
    public const MAX_KILOBYTES = 5120;

    public const MAX_EDGE = 4500;

    private const STORED_EDGE = 800;

    public function store(UploadedFile $file, int $brokerId): string
    {
        $binary = $this->encode($file);
        $path = 'brokers/'.$brokerId.'/'.Str::uuid()->toString().'.jpg';

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    private function encode(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw ValidationException::withMessages([
                'photo' => 'Envie uma imagem JPG, PNG ou WebP.',
            ]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::STORED_EDGE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        ob_start();
        imagejpeg($canvas, null, 85);
        imagedestroy($canvas);
        $binary = ob_get_clean();

        if ($binary === false || $binary === '') {
            throw ValidationException::withMessages([
                'photo' => 'Não foi possível processar a fotografia.',
            ]);
        }

        return $binary;
    }
}
