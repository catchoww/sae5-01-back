<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Stores the place images of the riddles in public/, under /creator so that the player app
 * reaches them through the same proxy as the back office.
 */
final readonly class RiddleImageUploader
{
    public const string PUBLIC_PATH = '/creator/uploads/riddles';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/creator/uploads/riddles')]
        private string $directory,
    ) {
    }

    /**
     * Moves the image under a random name and returns its URL path.
     */
    public function upload(UploadedFile $image): string
    {
        $name = \sprintf('%s.%s', bin2hex(random_bytes(12)), $image->guessExtension() ?? 'bin');
        $image->move($this->directory, $name);

        return self::PUBLIC_PATH.'/'.$name;
    }

    /**
     * Deletes an image stored by upload(). Any other path, such as an image of the fixtures, is left alone.
     */
    public function remove(?string $path): void
    {
        if (null === $path || !str_starts_with($path, self::PUBLIC_PATH.'/')) {
            return;
        }

        $file = $this->directory.'/'.basename($path);
        if (is_file($file)) {
            unlink($file);
        }
    }
}
