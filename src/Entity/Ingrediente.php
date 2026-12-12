<?php

namespace App\Entity;

use App\Enum\Pasillo;
use App\Repository\IngredienteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Ingrediente del catálogo común a todos los usuarios. Ver doc/COCINA.md.
 */
#[ORM\Entity(repositoryClass: IngredienteRepository::class)]
#[UniqueEntity(fields: ['nombre'], message: 'Ya existe un ingrediente con ese nombre.')]
class Ingrediente
{
    public const MAX_LONGITUD = 255;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: self::MAX_LONGITUD, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: self::MAX_LONGITUD)]
    private ?string $nombre = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notas = null;

    /**
     * Básico de despensa (sal, agua, aceite...): se da por hecho que se tiene.
     * «¿Qué cocino?» no lo cuenta entre lo que falta. Lo marca un administrador.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $basico = false;

    /** Pasillo del súper, para agrupar la lista de la compra. Lo pone un administrador. */
    #[ORM\Column(length: 20, nullable: true, enumType: Pasillo::class)]
    private ?Pasillo $pasillo = null;

    /**
     * Líneas de receta que usan el ingrediente.
     *
     * @var Collection<int, RecetaIngrediente>
     */
    #[ORM\OneToMany(targetEntity: RecetaIngrediente::class, mappedBy: 'ingrediente')]
    private Collection $usos;

    public function __construct(?string $nombre = null)
    {
        $this->usos = new ArrayCollection();
        if ($nombre !== null) {
            $this->setNombre($nombre);
        }
    }

    public function __toString(): string
    {
        return (string) $this->nombre;
    }

    /**
     * Limpia un nombre escrito por el usuario: sin caracteres de control,
     * espacios simples y sin espacios al principio ni al final.
     */
    public static function normalizarNombre(string $nombre): string
    {
        $nombre = (string) preg_replace('/\p{C}/u', '', $nombre);

        return trim((string) preg_replace('/\s+/u', ' ', $nombre));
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
        $this->nombre = self::normalizarNombre($nombre);

        return $this;
    }

    public function isBasico(): bool
    {
        return $this->basico;
    }

    public function setBasico(bool $basico): static
    {
        $this->basico = $basico;

        return $this;
    }

    public function getPasillo(): ?Pasillo
    {
        return $this->pasillo;
    }

    public function setPasillo(?Pasillo $pasillo): static
    {
        $this->pasillo = $pasillo;

        return $this;
    }

    public function getNotas(): ?string
    {
        return $this->notas;
    }

    public function setNotas(?string $notas): static
    {
        $this->notas = $notas;

        return $this;
    }

    /**
     * @return Collection<int, RecetaIngrediente>
     */
    public function getUsos(): Collection
    {
        return $this->usos;
    }

    public function estaEnUso(): bool
    {
        return !$this->usos->isEmpty();
    }

    /**
     * Recetas distintas que usan el ingrediente.
     *
     * @return Receta[]
     */
    public function getRecetas(): array
    {
        $recetas = [];
        foreach ($this->usos as $uso) {
            if ($receta = $uso->getReceta()) {
                $recetas[spl_object_id($receta)] = $receta;
            }
        }

        return array_values($recetas);
    }
}
