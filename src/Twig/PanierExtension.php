<?php

namespace App\Twig;

use App\Service\Panier;
use Twig\Attribute\AsTwigFunction;

final class PanierExtension
{
    public function __construct(private Panier $panier)
    {
    }

    #[AsTwigFunction('panier_nombre')]
    public function nombre(): int
    {
        return $this->panier->nombreArticles();
    }
}
