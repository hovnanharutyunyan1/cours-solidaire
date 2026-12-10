<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\Participation;
use App\Service\AttributionDossard;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;

/**
 * Attribue automatiquement un dossard quand une participation passe au
 * statut « validé », sans attendre une action manuelle de l'organisateur.
 *
 * On utilise preUpdate (et non onFlush) car cet événement est déclenché
 * à l'intérieur de la transaction de flush : le verrou pessimiste sur la
 * course et la lecture du prochain numéro y sont donc valides.
 *
 * Doctrine recalcule automatiquement le change set après preUpdate, la
 * nouvelle valeur de numero_dossard est donc bien écrite par l'UPDATE.
 */
#[AsDoctrineListener(event: Events::preUpdate)]
class ParticipationDossardListener
{
    public function __construct(
        private readonly AttributionDossard $attributionDossard,
    ) {
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Participation) {
            return;
        }

        if (!$args->hasChangedField('statut')) {
            return;
        }

        if (Participation::STATUT_VALIDE !== $entity->getStatut()) {
            return;
        }

        if (null !== $entity->getNumeroDossard()) {
            return;
        }

        $this->attributionDossard->preparerDossard($entity);
    }
}
