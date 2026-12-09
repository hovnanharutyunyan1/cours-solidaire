<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CoureurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CoureurRepository::class)]
#[ORM\Table(name: 't_coureur')]
class Coureur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_coureur')]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}
