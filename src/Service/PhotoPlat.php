<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Range les photos envoyées depuis l'administration dans public/uploads/plats.
 */
final readonly class PhotoPlat
{
    private const string DOSSIER = 'uploads/plats/';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/')]
        private string $dossierPublic,
        private Filesystem $filesystem,
    ) {
    }

    /** @return string le chemin de la photo depuis public/ */
    public function enregistrer(UploadedFile $photo): string
    {
        // Le nom et l'extension fournis par le navigateur ne sont pas fiables.
        $nom = bin2hex(random_bytes(16)).'.'.$photo->guessExtension();
        $photo->move($this->dossierPublic.self::DOSSIER, $nom);

        return self::DOSSIER.$nom;
    }

    /** Ne touche qu'aux photos envoyées : une URL ou un autre fichier de public/ est ignoré. */
    public function supprimer(?string $image): void
    {
        if (null !== $image && self::DOSSIER.basename($image) === $image) {
            $this->filesystem->remove($this->dossierPublic.$image);
        }
    }
}
