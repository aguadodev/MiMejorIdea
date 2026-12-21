<?php

namespace App\Entity;

use App\Repository\RecetaEtiquetaRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Etiqueta libre de un usuario para clasificar sus recetas (vegetariana,
 * para tupper, rápida, de temporada...).
 *
 * Cada usuario tiene sus propias etiquetas, como en los temas del cancionero.
 */
#[ORM\Entity(repositoryClass: RecetaEtiquetaRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_receta_etiqueta_user_nombre', columns: ['user_id', 'nombre'])]
class RecetaEtiqueta implements EtiquetaInterface
{
    use EtiquetaCompartibleTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: self::MAX_LONGITUD)]
    private ?string $nombre = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    public function __construct(?User $user = null, ?string $nombre = null)
    {
        $this->user = $user;
        $this->nombre = $nombre;
    }

    public function __toString(): string
    {
        return (string) $this->nombre;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = $nombre;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
