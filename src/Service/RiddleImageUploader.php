<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The place images of the riddles.
 */
final readonly class RiddleImageUploader extends ImageUploader
{
    public const string PUBLIC_PATH = '/creator/uploads/riddles';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/creator/uploads/riddles')]
        string $directory,
    ) {
        parent::__construct($directory, self::PUBLIC_PATH);
    }
}
