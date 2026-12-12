<?php

namespace App\Entity;

use App\Enum\MenuMomento;
use App\Repository\MenuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Menú semanal de un usuario: qué se come cada día de la semana (de lunes a
 * domingo) en cada momento. Es privado de su propietario. Ver doc/COCINA.md.
 */
#[ORM\Entity(repositoryClass: MenuRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'uniq_menu_user_semana', columns: ['user_id', 'semana'])]
#[UniqueEntity(fields: ['user', 'semana'], message: 'Ya tienes un menú para esa semana.', errorPath: 'semana')]
class Menu
{
    public const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    /** Lunes de la semana del menú. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Indica la semana.')]
    private ?\DateTimeImmutable $semana = null;

    /** Raciones por defecto de cada comida. */
    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotNull(message: 'Indica cuántos coméis.')]
    #[Assert\Range(min: 1, max: 50)]
    private ?int $comensales = 2;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $notas = null;

    /** @var Collection<int, MenuComida> */
    #[ORM\OneToMany(targetEntity: MenuComida::class, mappedBy: 'menu', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['dia' => 'ASC', 'id' => 'ASC'])]
    private Collection $comidas;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->comidas = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    /** Lunes de la semana a la que pertenece la fecha, a las 00:00. */
    public static function lunesDe(\DateTimeInterface $fecha): \DateTimeImmutable
    {
        $dia = \DateTimeImmutable::createFromInterface($fecha)->setTime(0, 0);

        return $dia->modify('-' . ((int) $dia->format('N') - 1) . ' days');
    }

    #[ORM\PreUpdate]
    public function marcarActualizado(): void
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

    public function getSemana(): ?\DateTimeImmutable
    {
        return $this->semana;
    }

    /** Se guarda siempre el lunes de la semana de la fecha dada. */
    public function setSemana(?\DateTimeInterface $fecha): static
    {
        $this->semana = $fecha !== null ? self::lunesDe($fecha) : null;

        return $this;
    }

    public function getDomingo(): ?\DateTimeImmutable
    {
        return $this->semana?->modify('+6 days');
    }

    /** Fecha de un día de la semana (0 = lunes). */
    public function getFecha(int $dia): ?\DateTimeImmutable
    {
        return $this->semana?->modify("+$dia days");
    }

    /** «Semana del 14 al 20/12/2026». */
    public function getNombre(): string
    {
        if ($this->semana === null) {
            return 'Menú';
        }
        $domingo = $this->getDomingo();
        $desde = $this->semana->format('m') === $domingo->format('m') ? $this->semana->format('j') : $this->semana->format('j/m');

        return sprintf('Semana del %s al %s', $desde, $domingo->format('j/m/Y'));
    }

    public function getComensales(): ?int
    {
        return $this->comensales;
    }

    public function setComensales(?int $comensales): static
    {
        $this->comensales = $comensales;

        return $this;
    }

    public function getNotas(): ?string
    {
        return $this->notas;
    }

    public function setNotas(?string $notas): static
    {
        $this->notas = $notas !== null && trim($notas) !== '' ? trim($notas) : null;

        return $this;
    }

    /**
     * @return Collection<int, MenuComida>
     */
    public function getComidas(): Collection
    {
        return $this->comidas;
    }

    /**
     * Comidas de un hueco de la cuadrícula, en el orden en que se añadieron.
     *
     * @return MenuComida[]
     */
    public function getComidasDe(int $dia, MenuMomento $momento): array
    {
        return array_values($this->comidas->filter(
            fn (MenuComida $c) => $c->getDia() === $dia && $c->getMomento() === $momento
        )->toArray());
    }

    /**
     * Momentos que tienen alguna comida, en su orden (para no mostrar
     * columnas vacías al imprimir). Sin comidas, los habituales.
     *
     * @return MenuMomento[]
     */
    public function getMomentosUsados(): array
    {
        $usados = [];
        foreach ($this->comidas as $comida) {
            $usados[$comida->getMomento()->value] = $comida->getMomento();
        }
        usort($usados, fn (MenuMomento $a, MenuMomento $b) => $a->orden() <=> $b->orden());

        return $usados;
    }

    public function addComida(MenuComida $comida): static
    {
        if (!$this->comidas->contains($comida)) {
            $this->comidas->add($comida);
            $comida->setMenu($this);
        }

        return $this;
    }

    public function removeComida(MenuComida $comida): static
    {
        if ($this->comidas->removeElement($comida) && $comida->getMenu() === $this) {
            $comida->setMenu(null);
        }

        return $this;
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
