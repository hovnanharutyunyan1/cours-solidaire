<?php

namespace App\Service;

use App\Entity\CourseSolidaire;
use App\Entity\Participation;
use App\Repository\ParticipationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Attribue les numéros de dossard des participations validées.
 *
 * Un dossard est unique par course (donc par édition). Le verrou pessimiste
 * sur la course sérialise les attributions concurrentes ; la contrainte
 * d'unicité en base reste le garde-fou ultime.
 */
class AttributionDossard
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ParticipationRepository $participationRepository,
    ) {
    }

    /**
     * Attribue un dossard à une participation validée.
     *
     * @return int le numéro de dossard (existant ou nouvellement attribué)
     */
    public function attribuer(Participation $participation): int
    {
        if (null !== $participation->getNumeroDossard()) {
            return $participation->getNumeroDossard();
        }

        $this->assertPeutRecevoirDossard($participation);

        $this->entityManager->wrapInTransaction(function () use ($participation): void {
            $this->preparerDossard($participation);
            $this->entityManager->flush();
        });

        return $participation->getNumeroDossard()
            ?? throw new \LogicException('Le dossard n’a pas pu être attribué.');
    }

    /**
     * Attribue un dossard à toutes les participations validées d'une course
     * qui n'en ont pas encore.
     *
     * @return int le nombre de dossards attribués
     */
    public function attribuerDossardsManquants(CourseSolidaire $course): int
    {
        $participations = $this->participationRepository->findValideesSansDossard($course);
        if ([] === $participations) {
            return 0;
        }

        $nombre = 0;

        $this->entityManager->wrapInTransaction(function () use ($course, $participations, &$nombre): void {
            $this->entityManager->lock($course, LockMode::PESSIMISTIC_WRITE);

            // Un seul calcul du maximum : le numéro est ensuite incrémenté
            // localement, car la base ne voit pas encore les modifications
            // non flushées (Doctrine ORM ne fait pas d'auto-flush).
            $prochain = $this->participationRepository->prochainNumeroDossard($course);

            foreach ($participations as $participation) {
                if (null !== $participation->getNumeroDossard()) {
                    continue;
                }

                $participation->setNumeroDossard($prochain);
                ++$prochain;
                ++$nombre;
            }

            $this->entityManager->flush();
        });

        return $nombre;
    }

    /**
     * Calcule et affecte le dossard sans flush.
     *
     * Utilisé aussi par l'écouteur Doctrine, qui doit modifier l'entité
     * avant l'exécution du flush en cours.
     */
    public function preparerDossard(Participation $participation): void
    {
        if (null !== $participation->getNumeroDossard()) {
            return;
        }

        $this->assertPeutRecevoirDossard($participation);

        $course = $participation->getCourseSolidaire();
        if (null === $course) {
            throw new \LogicException('La participation doit être rattachée à une course.');
        }

        $this->entityManager->lock($course, LockMode::PESSIMISTIC_WRITE);
        $participation->setNumeroDossard($this->participationRepository->prochainNumeroDossard($course));
    }

    private function assertPeutRecevoirDossard(Participation $participation): void
    {
        if (!$participation->estValide()) {
            throw new \DomainException('Seule une participation validée peut recevoir un numéro de dossard.');
        }

        if (null === $participation->getCourseSolidaire()) {
            throw new \LogicException('La participation doit être rattachée à une course.');
        }
    }
}
