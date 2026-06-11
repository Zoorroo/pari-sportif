<?php

namespace App\DataFixtures;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use App\Enum\SportEventStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class SportEventFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $draft = $this->createEvent(
            'OM - PSG (amical)',
            'Football',
            'Olympique de Marseille vs Paris Saint-Germain',
            new \DateTimeImmutable('+7 days'),
            SportEventStatus::BROUILLON,
            ['Victoire OM', 'Match nul', 'Victoire PSG'],
        );
        $manager->persist($draft);
        $this->addReference('event-draft', $draft);

        $published = $this->createEvent(
            'Roland-Garros - Finale',
            'Tennis',
            'Joueur A vs Joueur B',
            new \DateTimeImmutable('+3 days'),
            SportEventStatus::PUBLIE,
            ['Victoire Joueur A', 'Victoire Joueur B'],
        );
        $manager->persist($published);
        $this->addReference('event-published', $published);

        $closed = $this->createEvent(
            'Tour de France - Étape 12',
            'Cyclisme',
            'Peloton',
            new \DateTimeImmutable('+1 day'),
            SportEventStatus::FERME,
            ['Victoire échappée', 'Victoire peloton'],
        );
        $manager->persist($closed);
        $this->addReference('event-closed', $closed);

        $terminated = $this->createEvent(
            'Ligue 1 - Classico',
            'Football',
            'Olympique de Marseille vs Paris Saint-Germain',
            new \DateTimeImmutable('-2 days'),
            SportEventStatus::TERMINE,
            ['Victoire OM', 'Match nul', 'Victoire PSG'],
        );
        $terminatedOutcomes = $terminated->getOutcomes()->getValues();
        $terminatedOutcomes[0]->setCurrentOdds('2.50');
        $terminatedOutcomes[1]->setCurrentOdds('3.20');
        $terminatedOutcomes[2]->setCurrentOdds('1.80');
        $manager->persist($terminated);
        $this->addReference('event-terminated', $terminated);

        $manager->flush();
    }

    /** @param list<string> $outcomeLabels */
    private function createEvent(
        string $name,
        string $sport,
        string $participants,
        \DateTimeImmutable $startDate,
        SportEventStatus $status,
        array $outcomeLabels,
    ): SportEvent {
        $event = new SportEvent();
        $event->setName($name);
        $event->setSport($sport);
        $event->setParticipants($participants);
        $event->setStartDate($startDate);
        $event->setStatus($status);

        foreach ($outcomeLabels as $label) {
            $outcome = new Outcome();
            $outcome->setLabel($label);
            $outcome->setCurrentOdds(Outcome::DEFAULT_ODDS);
            $event->addOutcome($outcome);
        }

        return $event;
    }
}
