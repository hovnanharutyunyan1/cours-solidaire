<?php

namespace App\Entity;

use App\Repository\OrganisateurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrganisateurRepository::class)]
#[ORM\Table(name: 't_organisateur')]
class Organisateur extends Utilisateur
{
    public function getRoles(): array
    {
        return array_unique([...parent::getRoles(), 'ROLE_ORGANISATEUR']);
    }
}
