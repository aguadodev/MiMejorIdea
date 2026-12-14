<?php

namespace App\Entity;

use App\Enum\Pasillo;
use App\Enum\Unidad;
use App\Repository\ProductoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * «Mis productos»: lo que un usuario compra de verdad, con su marca y
 * formato («Leche entera Larsa 1 l», «Papel higiénico»). Es de cada usuario
 * (más adelante, de su grupo o casa). Puede corresponder a un ingrediente
 * del catálogo, para que la lista hecha desde el menú lo use en su lugar, y
 * tener enlaces a su ficha en las tiendas online. Ver doc/COCINA.md, 8.2 y 8.3.
 */
#[ORM\Entity(repositoryClass: ProductoRepository::class)]
#[ORM\Table(name: 'producto')]
#[ORM\UniqueConstraint(name: 'uniq_producto_user_nombre', columns: ['user_id', 'nombre'])]
#[UniqueEntity(fields: ['user', 'nombre'], message: 'Ya tienes un producto con ese nombre.', errorPath: 'nombre', repositoryMethod: 'findMismoNombre')]
class Producto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Escribe el nombre del producto.')]
    #[Assert\Length(max: 100)]
    private ?string $nombre = null;

    #[ORM\Column(length: 20, nullable: true, enumType: Pasillo::class)]
    private ?Pasillo $pasillo = null;

    /** Ingrediente del catálogo al que corresponde (la leche concreta del ingrediente «Leche»). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Ingrediente $ingrediente = null;

    /** Contenido de un envase: 1 l, 500 g, 6 ud... */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3, nullable: true)]
    #[Assert\Positive(message: 'La cantidad del envase debe ser mayor que cero.')]
    #[Assert\LessThan(1000000)]
    private ?string $envaseCantidad = null;

    #[ORM\Column(length: 10, nullable: true, enumType: Unidad::class)]
    private ?Unidad $envaseUnidad = null;

    /** Se compra casi siempre: sale en «Añadir habituales». */
    #[ORM\Column(options: ['default' => false])]
    private bool $habitual = false;

    /** Cuánto se suele comprar («2 paquetes»). */
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $cantidadHabitual = null;

    /** @var Collection<int, ProductoEnlace> */
    #[ORM\OneToMany(targetEntity: ProductoEnlace::class, mappedBy: 'producto', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['supermercado' => 'ASC'])]
    #[Assert\Valid]
    private Collection $enlaces;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->enlaces = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validar(ExecutionContextInterface $context): void
    {
        if (($this->envaseCantidad === null) !== ($this->envaseUnidad === null)) {
            $context->buildViolation('Indica la cantidad y la unidad del envase, o ninguna de las dos.')
                ->atPath('envaseCantidad')->addViolation();
        }

        $vistos = [];
        foreach ($this->enlaces as $enlace) {
            $clave = $enlace->getSupermercado();
            if ($clave !== '' && isset($vistos[$clave])) {
                $context->buildViolation(sprintf('Hay dos enlaces de %s: deja uno.', $enlace->getSupermercadoNombre()))
                    ->atPath('enlaces')->addViolation();

                return;
            }
            $vistos[$clave] = true;
        }
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function esPropietario(User $user): bool
    {
        return $this->user !== null && $this->user->getId() === $user->getId();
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

    public function getPasillo(): ?Pasillo
    {
        return $this->pasillo;
    }

    public function setPasillo(?Pasillo $pasillo): static
    {
        $this->pasillo = $pasillo;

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

    public function getEnvaseCantidad(): ?string
    {
        return $this->envaseCantidad;
    }

    public function setEnvaseCantidad(?string $cantidad): static
    {
        $this->envaseCantidad = $cantidad;

        return $this;
    }

    public function getEnvaseUnidad(): ?Unidad
    {
        return $this->envaseUnidad;
    }

    public function setEnvaseUnidad(?Unidad $unidad): static
    {
        $this->envaseUnidad = $unidad;

        return $this;
    }

    /** «1 l», «6 uds»; null si no se ha indicado. */
    public function getEnvase(): ?string
    {
        if ($this->envaseCantidad === null || $this->envaseUnidad === null) {
            return null;
        }
        $n = (float) $this->envaseCantidad;

        return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',') . ' ' . $this->envaseUnidad->abreviatura($n);
    }

    public function isHabitual(): bool
    {
        return $this->habitual;
    }

    public function setHabitual(bool $habitual): static
    {
        $this->habitual = $habitual;

        return $this;
    }

    public function getCantidadHabitual(): ?string
    {
        return $this->cantidadHabitual;
    }

    public function setCantidadHabitual(?string $cantidad): static
    {
        $cantidad = $cantidad !== null ? trim($cantidad) : null;
        $this->cantidadHabitual = $cantidad === '' ? null : $cantidad;

        return $this;
    }

    /** @return Collection<int, ProductoEnlace> */
    public function getEnlaces(): Collection
    {
        return $this->enlaces;
    }

    public function addEnlace(ProductoEnlace $enlace): static
    {
        if (!$this->enlaces->contains($enlace)) {
            $this->enlaces->add($enlace);
            $enlace->setProducto($this);
        }

        return $this;
    }

    public function removeEnlace(ProductoEnlace $enlace): static
    {
        if ($this->enlaces->removeElement($enlace) && $enlace->getProducto() === $this) {
            $enlace->setProducto(null);
        }

        return $this;
    }

    /** Enlace a la tienda de ese supermercado, si lo hay. */
    public function getEnlace(string $supermercado): ?ProductoEnlace
    {
        foreach ($this->enlaces as $enlace) {
            if ($enlace->getSupermercado() === $supermercado) {
                return $enlace;
            }
        }

        return null;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
