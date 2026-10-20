<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CrewRepository;

/**
 * Join codes leave out 0, O, 1 and I, which players misread when they copy a code from a screen.
 */
final readonly class JoinCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const LENGTH = 8;

    public function __construct(
        private CrewRepository $crewRepository,
    ) {
    }

    public function generate(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::LENGTH; ++$i) {
                $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
        } while (null !== $this->crewRepository->findOneBy(['joinCode' => $code]));

        return $code;
    }
}
