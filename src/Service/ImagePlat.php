<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Enregistre et supprime les photos des plats. */
final class ImagePlat
{
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private string $dossierPlats)
    {
    }

    /**
     * Le nom d'origine est ignoré (il vient de l'utilisateur) et l'extension
     * est déduite du contenu réel du fichier, pas de son nom.
     */
    public function enregistrer(UploadedFile $fichier): string
    {
        $extension = self::TYPES[$fichier->getMimeType()] ?? throw new \InvalidArgumentException('Type de fichier refusé.');
        $nom = bin2hex(random_bytes(16)).'.'.$extension;
        $fichier->move($this->dossierPlats, $nom);

        return $nom;
    }

    public function supprimer(?string $nom): void
    {
        if ($nom) {
            (new Filesystem())->remove($this->dossierPlats.'/'.basename($nom));
        }
    }
}
