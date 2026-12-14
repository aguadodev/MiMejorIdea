<?php

namespace App\Entity;

use App\Util\Supermercado;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Ficha de un producto en la tienda online de un supermercado. El
 * supermercado se deduce de la URL (ver Util\Supermercado).
 */
#[ORM\Entity]
#[ORM\Table(name: 'producto_enlace')]
class ProductoEnlace
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'enlaces')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Producto $producto = null;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank(message: 'Pega la dirección de la ficha del producto en la tienda.')]
    #[Assert\Length(max: 500)]
    #[Assert\Url(message: 'No es una dirección web válida.', protocols: ['http', 'https'], requireTld: true)]
    private ?string $url = null;

    /** Clave del supermercado («froiz», «gadis», «ejemplo.es»). */
    #[ORM\Column(length: 60)]
    private string $supermercado = '';

    /** El producto ya está en la lista que el usuario tiene guardada en esa tienda. */
    #[ORM\Column(options: ['default' => false])]
    private bool $enMiLista = false;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url !== null ? trim($url) : null;
        $this->supermercado = Supermercado::clave($this->url) ?? '';

        return $this;
    }

    public function getSupermercado(): string
    {
        return $this->supermercado;
    }

    public function getSupermercadoNombre(): string
    {
        return Supermercado::nombre($this->supermercado);
    }

    public function isEnMiLista(): bool
    {
        return $this->enMiLista;
    }

    public function setEnMiLista(bool $enMiLista): static
    {
        $this->enMiLista = $enMiLista;

        return $this;
    }
}
