<?php

namespace App\Enum;

enum StatutCommande: string
{
    case EnAttente = 'en_attente';
    case EnPreparation = 'en_preparation';
    case Prete = 'prete';
    case Livree = 'livree';
    case Annulee = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::EnPreparation => 'En préparation',
            self::Prete => 'Prête',
            self::Livree => 'Livrée',
            self::Annulee => 'Annulée',
        };
    }
}
