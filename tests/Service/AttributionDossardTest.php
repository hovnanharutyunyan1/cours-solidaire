<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\CourseSolidaire;
use App\Entity\Participation;
use App\Repository\ParticipationRepository;
use App\Service\AttributionDossard;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
final class AttributionDossardTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private ParticipationRepository $participationRepository;
    private AttributionDossard $service;
    private CourseSolidaire $course;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->participationRepository = $this->createMock(ParticipationRepository::class);

        $this->entityManager
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback) => $callback());

        $this->service = new AttributionDossard($this->entityManager, $this->participationRepository);
        $this->course = new CourseSolidaire();
    }

    #[Test]
    public function il_attribue_le_prochain_numero_a_une_participation_validee(): void
    {
        $participation = $this->participationValidee();
        $this->participationRepository->method('prochainNumeroDossard')->willReturn(1);

        $numero = $this->service->attribuer($participation);

        self::assertSame(1, $numero);
        self::assertSame(1, $participation->getNumeroDossard());
    }

    #[Test]
    public function il_conserve_le_dossard_deja_attribue(): void
    {
        $participation = $this->participationValidee();
        $participation->setNumeroDossard(7);

        $this->participationRepository
            ->expects(self::never())
            ->method('prochainNumeroDossard');

        self::assertSame(7, $this->service->attribuer($participation));
    }

    #[Test]
    public function il_refuse_une_participation_non_validee(): void
    {
        $participation = new Participation();
        $participation->setCourseSolidaire($this->course);
        $participation->setStatut(Participation::STATUT_AUTORISATION_MANQUANTE);

        $this->expectException(\DomainException::class);

        $this->service->attribuer($participation);
    }

    #[Test]
    public function il_attribue_les_dossards_manquants_et_retourne_le_nombre(): void
    {
        $premiere = $this->participationValidee();
        $deuxieme = $this->participationValidee();
        $troisieme = $this->participationValidee();

        $this->participationRepository
            ->method('findValideesSansDossard')
            ->willReturn([$premiere, $deuxieme, $troisieme]);

        // Le maximum n'est lu qu'une fois ; les numéros suivants sont
        // incrémentés localement pour rester uniques.
        $this->participationRepository
            ->method('prochainNumeroDossard')
            ->willReturn(5);

        $nombre = $this->service->attribuerDossardsManquants($this->course);

        self::assertSame(3, $nombre);
        self::assertSame([5, 6, 7], array_map(
            static fn (Participation $participation): ?int => $participation->getNumeroDossard(),
            [$premiere, $deuxieme, $troisieme],
        ));
    }

    #[Test]
    public function il_ne_fait_rien_s_il_n_y_a_aucun_dossard_manquant(): void
    {
        $this->participationRepository
            ->method('findValideesSansDossard')
            ->willReturn([]);

        $this->entityManager
            ->expects(self::never())
            ->method('wrapInTransaction');

        self::assertSame(0, $this->service->attribuerDossardsManquants($this->course));
    }

    private function participationValidee(): Participation
    {
        $participation = new Participation();
        $participation->setCourseSolidaire($this->course);
        $participation->setStatut(Participation::STATUT_VALIDE);

        return $participation;
    }
}
