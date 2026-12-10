<?php

namespace App\Entity;

use App\Repository\ParticipationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParticipationRepository::class)]
#[ORM\Table(name: 't_participation')]
#[ORM\UniqueConstraint(
    name: 'uniq_participation_course_dossard',
    columns: ['id_course_solidaire', 'numero_dossard'],
)]
class Participation
{
    public const STATUT_AUTORISATION_MANQUANTE = 'autorisation_manquante';
    public const STATUT_VALIDE = 'valide';
    public const STATUT_REFUSE = 'refuse';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_participation')]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $date = null;

    #[ORM\Column(name: 'auto_parentale')]
    private bool $autoParentale = false;

    #[ORM\Column(length: 30)]
    private string $statut = self::STATUT_AUTORISATION_MANQUANTE;

    #[ORM\Column(name: 'numero_dossard', nullable: true)]
    private ?int $numeroDossard = null;

    #[ORM\Column(name: 'email_parent', length: 180, nullable: true)]
    private ?string $emailParent = null;

    #[ORM\ManyToOne(targetEntity: Coureur::class, inversedBy: 'participations')]
    #[ORM\JoinColumn(name: 'id_coureur', referencedColumnName: 'id_utilisateur', nullable: false)]
    private ?Coureur $coureur = null;

    #[ORM\ManyToOne(targetEntity: CourseSolidaire::class)]
    #[ORM\JoinColumn(name: 'id_course_solidaire', referencedColumnName: 'id_course_solidaire', nullable: false)]
    private ?CourseSolidaire $courseSolidaire = null;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function isAutoParentale(): bool
    {
        return $this->autoParentale;
    }

    public function setAutoParentale(bool $autoParentale): static
    {
        $this->autoParentale = $autoParentale;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        if (!\in_array($statut, [
            self::STATUT_AUTORISATION_MANQUANTE,
            self::STATUT_VALIDE,
            self::STATUT_REFUSE,
        ], true)) {
            throw new \InvalidArgumentException(\sprintf('Statut de participation inconnu : "%s".', $statut));
        }

        $this->statut = $statut;

        return $this;
    }

    public function estValide(): bool
    {
        return self::STATUT_VALIDE === $this->statut;
    }

    public function getNumeroDossard(): ?int
    {
        return $this->numeroDossard;
    }

    public function setNumeroDossard(?int $numeroDossard): static
    {
        if (null !== $numeroDossard && $numeroDossard < 1) {
            throw new \InvalidArgumentException('Le numéro de dossard doit être un entier positif.');
        }

        $this->numeroDossard = $numeroDossard;

        return $this;
    }

    public function getEmailParent(): ?string
    {
        return $this->emailParent;
    }

    public function setEmailParent(?string $emailParent): static
    {
        $this->emailParent = $emailParent;

        return $this;
    }

    public function getCoureur(): ?Coureur
    {
        return $this->coureur;
    }

    public function setCoureur(?Coureur $coureur): static
    {
        $this->coureur = $coureur;

        return $this;
    }

    public function getCourseSolidaire(): ?CourseSolidaire
    {
        return $this->courseSolidaire;
    }

    public function setCourseSolidaire(?CourseSolidaire $courseSolidaire): static
    {
        $this->courseSolidaire = $courseSolidaire;

        return $this;
    }
}
