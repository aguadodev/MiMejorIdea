<?php

namespace App\Entity;

use App\Enum\Pasillo;
use App\Repository\ListaCompraItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Producto de una lista de la compra. Todo se guarda como texto (nombre,
 * cantidad, para qué recetas) porque la lista es una copia: no cambia si
 * luego cambian las recetas o el catálogo de ingredientes.
 */
#[ORM\Entity(repositoryClass: ListaCompraItemRepository::class)]
#[ORM\Table(name: 'lista_compra_item')]
class ListaCompraItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?ListaCompra $lista = null;

    /** Ingrediente del catálogo; null en lo añadido a mano o si se borró. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Ingrediente $ingrediente = null;

    /** Uno de «Mis productos» (para sus enlaces a las tiendas); null si no lo es o si se borró. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Producto $producto = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Escribe qué hay que comprar.')]
    #[Assert\Length(max: 255)]
    private ?string $nombre = null;

    /** «1,2 kg + 2 latas»; null si ninguna receta dice cuánto. */
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $cantidad = null;

    /** «Para: Tortilla, Lentejas» o una nota escrita a mano. */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $detalle = null;

    #[ORM\Column(length: 20, nullable: true, enumType: Pasillo::class)]
    private ?Pasillo $pasillo = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $comprado = false;

    /** Añadido a mano (no sale del menú). */
    #[ORM\Column(options: ['default' => false])]
    private bool $manual = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLista(): ?ListaCompra
    {
        return $this->lista;
    }

    public function setLista(?ListaCompra $lista): static
    {
        $this->lista = $lista;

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

    public function getProducto(): ?Producto
    {
        return $this->producto;
    }

    public function setProducto(?Producto $producto): static
    {
        $this->producto = $producto;

        return $this;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(?string $nombre): static
    {
        $this->nombre = $nombre !== null ? trim($nombre) : null;

        return $this;
    }

    public function getCantidad(): ?string
    {
        return $this->cantidad;
    }

    public function setCantidad(?string $cantidad): static
    {
        $cantidad = $cantidad !== null ? trim($cantidad) : null;
        $this->cantidad = $cantidad === '' ? null : $cantidad;

        return $this;
    }

    public function getDetalle(): ?string
    {
        return $this->detalle;
    }

    public function setDetalle(?string $detalle): static
    {
        $detalle = $detalle !== null ? trim($detalle) : null;
        $this->detalle = $detalle === '' ? null : mb_substr($detalle, 0, 255);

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

    public function isComprado(): bool
    {
        return $this->comprado;
    }

    public function setComprado(bool $comprado): static
    {
        $this->comprado = $comprado;

        return $this;
    }

    public function isManual(): bool
    {
        return $this->manual;
    }

    public function setManual(bool $manual): static
    {
        $this->manual = $manual;

        return $this;
    }

    /** «Tomate: 500 g» (para el texto que se comparte). */
    public function getTexto(): string
    {
        return $this->nombre . ($this->cantidad !== null ? ': ' . $this->cantidad : '');
    }
}
