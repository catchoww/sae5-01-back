<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Stores uploaded images in a folder of public/creator/uploads, so that the player app reaches
 * them through the same proxy as the back office. In Docker, that folder is the "uploads" volume.
 */
abstract readonly class ImageUploader
{
    public function __construct(
        private string $directory,
        private string $publicPath,
    ) {
    }

    /**
     * Moves the image under a random name and returns its URL path.
     */
    public function upload(UploadedFile $image): string
    {
        $name = \sprintf('%s.%s', bin2hex(random_bytes(12)), $image->guessExtension() ?? 'bin');
        $image->move($this->directory, $name);

        return $this->publicPath.'/'.$name;
    }

    /**
     * Deletes an image stored by upload(). Any other path, such as an image of the fixtures, is left alone.
     */
    public function remove(?string $path): void
    {
        if (null === $path || !str_starts_with($path, $this->publicPath.'/')) {
            return;
        }

        $file = $this->directory.'/'.basename($path);
        if (is_file($file)) {
            unlink($file);
        }
    }
}
