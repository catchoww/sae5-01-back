<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The emblem images that designers upload for their hunts.
 */
final readonly class HuntEmblemUploader extends ImageUploader
{
    public const string PUBLIC_PATH = '/creator/uploads/emblems';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/creator/uploads/emblems')]
        string $directory,
    ) {
        parent::__construct($directory, self::PUBLIC_PATH);
    }
}
