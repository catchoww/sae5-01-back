<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\FunctionalTester;

final class HuntEmblemImageCest
{
    public function aCreatorUploadsAnEmblemImage(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);

        $path = $this->upload($I, $hunt, 'emblem.png');

        $I->assertStringStartsWith('/creator/uploads/emblems/', (string) $path);
        $I->assertFileExists($this->fileOf((string) $path));
    }

    public function aNewImageReplacesTheOldOne(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);
        $first = (string) $this->upload($I, $hunt, 'emblem.png');

        $second = (string) $this->upload($I, $hunt, 'emblem.png');

        $I->assertNotSame($first, $second);
        $I->assertFileDoesNotExist($this->fileOf($first));
        $I->assertFileExists($this->fileOf($second));
    }

    public function theImageIsRemovedOnRequest(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);
        $path = (string) $this->upload($I, $hunt, 'emblem.png');

        $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));
        $I->seeElement(\sprintf('img[src="%s"]', $path));
        $I->checkOption('#treasure_hunt_removeEmblemImage');
        $I->click('Enregistrer');

        $I->seeCurrentRouteIs('creator_hunt_index');
        $I->seeInRepository(TreasureHunt::class, ['id' => $hunt->getId(), 'emblemImagePath' => null]);
        $I->assertFileDoesNotExist($this->fileOf($path));
    }

    public function withoutAnImageThereIsNothingToRemove(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);

        $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));
        $I->dontSeeElement('#treasure_hunt_removeEmblemImage');
    }

    public function deletingTheHuntDeletesItsImage(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);
        $path = (string) $this->upload($I, $hunt, 'emblem.png');

        $I->amOnPage(\sprintf('/creator/hunts/%d/delete', $hunt->getId()));
        $I->click('Supprimer définitivement');

        $I->seeCurrentRouteIs('creator_hunt_index');
        $I->assertFileDoesNotExist($this->fileOf($path));
    }

    public function aFileTooBigShowsItsMessage(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);
        $big = codecept_data_dir('big.png');
        file_put_contents($big, str_repeat("\0", 1_100_000));

        try {
            $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));
            $I->attachFile('#treasure_hunt_emblemImage', 'big.png');
            $I->click('Enregistrer');
        } finally {
            unlink($big);
        }

        $I->see('L’image fait plus de 1 Mo.');
        $I->seeInRepository(TreasureHunt::class, ['id' => $hunt->getId(), 'emblemImagePath' => null]);
    }

    public function aFileOfAnotherTypeShowsItsMessage(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);

        $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));
        $I->attachFile('#treasure_hunt_emblemImage', 'notes.txt');
        $I->click('Enregistrer');

        $I->see('Envoie une image PNG, WebP ou JPEG.');
        $I->seeInRepository(TreasureHunt::class, ['id' => $hunt->getId(), 'emblemImagePath' => null]);
    }

    public function anImageThatIsNotSquareShowsItsMessage(FunctionalTester $I): void
    {
        $hunt = $this->signInWithDraft($I);

        $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));
        $I->attachFile('#treasure_hunt_emblemImage', 'banner.png');
        $I->click('Enregistrer');

        $I->see('L’image doit être carrée.');
        $I->seeInRepository(TreasureHunt::class, ['id' => $hunt->getId(), 'emblemImagePath' => null]);
    }

    private function signInWithDraft(FunctionalTester $I): TreasureHunt
    {
        /** @var User $creator */
        $creator = $I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']);
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $creator]);
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['team' => $team, 'status' => TreasureHuntStatus::Draft]);
        $I->amLoggedInAs($creator);

        return $hunt;
    }

    /**
     * Sends the image from the edit page and returns the path the hunt keeps.
     */
    private function upload(FunctionalTester $I, TreasureHunt $hunt, string $file): ?string
    {
        $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));
        $I->attachFile('#treasure_hunt_emblemImage', $file);
        $I->click('Enregistrer');
        $I->seeCurrentRouteIs('creator_hunt_index');

        $I->clearEntityManager();
        $path = $I->grabFromRepository(TreasureHunt::class, 'emblemImagePath', ['id' => $hunt->getId()]);

        return \is_string($path) ? $path : null;
    }

    private function fileOf(string $path): string
    {
        return codecept_root_dir('public'.$path);
    }
}
