<?php

namespace App\Entity;

use App\Enum\Unidad;
use App\Repository\RecetaIngredienteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Línea de ingredientes de una receta: "200 g de harina (tamizada)".
 *
 * La cantidad es opcional ("sal al gusto"). Un mismo ingrediente puede
 * aparecer en varias líneas (p. ej. azúcar para la masa y para la cobertura).
 */
#[ORM\Entity(repositoryClass: RecetaIngredienteRepository::class)]
#[ORM\Table(name: 'receta_ingrediente')]
class RecetaIngrediente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lineas')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Receta $receta = null;

    /** Un ingrediente en uso no se puede borrar (restricción en la base de datos). */
    #[ORM\ManyToOne(inversedBy: 'usos', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Indica el ingrediente.')]
    private ?Ingrediente $ingrediente = null;

    /** Cantidad decimal guardada como texto ("0.500") para no perder precisión. */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3, nullable: true)]
    #[Assert\Positive(message: 'La cantidad debe ser mayor que cero.')]
    #[Assert\LessThan(1000000)]
    private ?string $cantidad = null;

    #[ORM\Column(length: 10, nullable: true, enumType: Unidad::class)]
    private ?Unidad $unidad = null;

    /** Aclaración: "picada", "al gusto", "para decorar"... */
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $nota = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 0])]
    private int $posicion = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReceta(): ?Receta
    {
        return $this->receta;
    }

    public function setReceta(?Receta $receta): static
    {
        $this->receta = $receta;

        return $this;
    }

    public function getIngrediente(): ?Ingrediente
    {
        return $this->ingrediente;
    }

    public function setIngrediente(?Ingrediente $ingrediente): static
    {
        $this->ingrediente = $ingrediente;

        return $this;
    }

    public function getCantidad(): ?string
    {
        return $this->cantidad;
    }

    public function setCantidad(?string $cantidad): static
    {
        $this->cantidad = $cantidad;

        return $this;
    }

    public function getCantidadNumero(): ?float
    {
        return $this->cantidad !== null ? (float) $this->cantidad : null;
    }

    public function getUnidad(): ?Unidad
    {
        return $this->unidad;
    }

    public function setUnidad(?Unidad $unidad): static
    {
        $this->unidad = $unidad;

        return $this;
    }

    public function getNota(): ?string
    {
        return $this->nota;
    }

    public function setNota(?string $nota): static
    {
        $this->nota = $nota !== null && trim($nota) !== '' ? trim($nota) : null;

        return $this;
    }

    public function getPosicion(): int
    {
        return $this->posicion;
    }

    public function setPosicion(int $posicion): static
    {
        $this->posicion = $posicion;

        return $this;
    }
}
