<?php

namespace App\Form;

use App\Entity\Categorie;

/**
 * Les critères de recherche du menu : un critère vide ne filtre rien.
 */
final class RechercheMenu
{
    public ?string $nom = null;
    public ?Categorie $categorie = null;
    public ?string $prixMax = null;
    public bool $disponible = false;

    public function estVide(): bool
    {
        return null === $this->nom && null === $this->categorie && null === $this->prixMax && !$this->disponible;
    }
}
