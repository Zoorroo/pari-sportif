<?php

namespace App\DataFixtures;

use App\Entity\LimitModificationRequest;
use App\Entity\Utilisateur;
use App\Enum\LimitType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ResponsibleGamingFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [UtilisateurFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Utilisateur $user */
        $user = $this->getReference('user-1', Utilisateur::class);

        $request = new LimitModificationRequest();
        $request->setUser($user);
        $request->setLimitType(LimitType::DAILY_BET);
        $request->setOldValue('50.00');
        $request->setNewValue('100.00');
        $request->setEffectiveAt(new \DateTimeImmutable('+48 hours'));

        $manager->persist($request);
        $manager->flush();
    }
}
