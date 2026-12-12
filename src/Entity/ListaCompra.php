<?php

namespace App\Entity;

use App\Enum\Pasillo;
use App\Repository\ListaCompraRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lista de la compra. Se genera desde un menú, pero se guarda como copia:
 * cambiar el menú o las recetas después no la modifica, y se pueden marcar
 * productos comprados, añadir otros a mano y quitar lo que ya hay en casa.
 *
 * Es privada de su propietario, salvo que la comparta con un enlace secreto
 * (token): quien lo tenga puede verla y marcar lo comprado sin registrarse.
 */
#[ORM\Entity(repositoryClass: ListaCompraRepository::class)]
#[ORM\HasLifecycleCallbacks]
class ListaCompra
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Ponle un nombre a la lista.')]
    #[Assert\Length(max: 100)]
    private ?string $nombre = null;

    /** Menú del que salió (si se borra el menú, la lista se queda). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Menu $menu = null;

    /** Básicos de despensa que usan las recetas y no se han añadido. */
    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $basicos = null;

    /** Enlace secreto para compartir; null si no está compartida. */
    #[ORM\Column(length: 64, unique: true, nullable: true)]
    private ?string $token = null;

    /** @var Collection<int, ListaCompraItem> */
    #[ORM\OneToMany(targetEntity: ListaCompraItem::class, mappedBy: 'lista', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $items;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function __toString(): string
    {
        return (string) $this->nombre;
    }

    #[ORM\PreUpdate]
    public function marcarActualizada(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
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

    public function esPropietario(?User $user): bool
    {
        return $user !== null && $this->user !== null && $this->user->getId() === $user->getId();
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

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;

        return $this;
    }

    public function getBasicos(): ?string
    {
        return $this->basicos;
    }

    public function setBasicos(?string $basicos): static
    {
        $this->basicos = $basicos !== null && $basicos !== '' ? mb_substr($basicos, 0, 1000) : null;

        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    /** Crea un enlace secreto nuevo (el anterior deja de funcionar). */
    public function compartir(): static
    {
        $this->token = bin2hex(random_bytes(16));

        return $this;
    }

    public function dejarDeCompartir(): static
    {
        $this->token = null;

        return $this;
    }

    public function isCompartida(): bool
    {
        return $this->token !== null;
    }

    /**
     * @return Collection<int, ListaCompraItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(ListaCompraItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setLista($this);
        }

        return $this;
    }

    public function removeItem(ListaCompraItem $item): static
    {
        if ($this->items->removeElement($item) && $item->getLista() === $this) {
            $item->setLista(null);
        }

        return $this;
    }

    /**
     * Productos agrupados por pasillo, en el orden del súper; dentro de cada
     * pasillo, primero lo pendiente y luego por nombre. «Otros» al final.
     *
     * @return array<string, ListaCompraItem[]> nombre del pasillo => productos
     */
    public function getItemsPorPasillo(): array
    {
        $items = $this->items->toArray();
        usort($items, fn (ListaCompraItem $a, ListaCompraItem $b) => [
            $a->getPasillo()?->orden() ?? 99, $a->isComprado(), mb_strtolower((string) $a->getNombre()),
        ] <=> [
            $b->getPasillo()?->orden() ?? 99, $b->isComprado(), mb_strtolower((string) $b->getNombre()),
        ]);

        $grupos = [];
        foreach ($items as $item) {
            $grupos[$item->getPasillo()?->label() ?? Pasillo::OTROS][] = $item;
        }

        return $grupos;
    }

    public function getPendientes(): int
    {
        return $this->items->filter(fn (ListaCompraItem $i) => !$i->isComprado())->count();
    }

    public function getComprados(): int
    {
        return $this->items->count() - $this->getPendientes();
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
