<?php

namespace App\Entity;

use App\Enum\MenuMomento;
use App\Repository\MenuComidaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Una comida del menú: una receta (o un texto libre, como «Sobras» o «Comer
 * fuera») en un día y momento, con sus raciones.
 *
 * Guarda el título de la receta: si su autor la borra, la comida sigue en el
 * menú con ese título, ya sin receta (y sin ingredientes en la lista).
 */
#[ORM\Entity(repositoryClass: MenuComidaRepository::class)]
#[ORM\Table(name: 'menu_comida')]
class MenuComida
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'comidas')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Menu $menu = null;

    /** 0 = lunes ... 6 = domingo. */
    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotNull(message: 'Elige el día.')]
    #[Assert\Range(min: 0, max: 6)]
    private ?int $dia = null;

    #[ORM\Column(length: 20, enumType: MenuMomento::class)]
    #[Assert\NotNull(message: 'Elige el momento.')]
    private ?MenuMomento $momento = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Receta $receta = null;

    /** Título de la receta al añadirla, o el texto libre. */
    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255)]
    private ?string $titulo = null;

    /** Null: las del menú (comensales). */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 1, max: 100)]
    private ?int $raciones = null;

    /** Se añadió con una receta (para saber si luego se borró). */
    #[ORM\Column(options: ['default' => false])]
    private bool $deReceta = false;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDia(): ?int
    {
        return $this->dia;
    }

    public function setDia(?int $dia): static
    {
        $this->dia = $dia;

        return $this;
    }

    public function getMomento(): ?MenuMomento
    {
        return $this->momento;
    }

    public function setMomento(?MenuMomento $momento): static
    {
        $this->momento = $momento;

        return $this;
    }

    public function getReceta(): ?Receta
    {
        return $this->receta;
    }

    /** Al elegir receta se copia su título. */
    public function setReceta(?Receta $receta): static
    {
        $this->receta = $receta;
        if ($receta !== null) {
            $this->titulo = $receta->getTitulo();
            $this->deReceta = true;
        }

        return $this;
    }

    public function getTitulo(): ?string
    {
        return $this->titulo;
    }

    /** Texto libre; si hay receta manda su título. */
    public function setTitulo(?string $titulo): static
    {
        if ($this->receta === null) {
            $titulo = $titulo !== null ? trim($titulo) : null;
            $this->titulo = $titulo === '' ? null : $titulo;
        }

        return $this;
    }

    public function getRaciones(): ?int
    {
        return $this->raciones;
    }

    public function setRaciones(?int $raciones): static
    {
        $this->raciones = $raciones;

        return $this;
    }

    /** Raciones que se cocinan: las propias o los comensales del menú. */
    public function getRacionesEfectivas(): int
    {
        return $this->raciones ?? $this->menu?->getComensales() ?? 1;
    }

    /** Se añadió con receta y su autor la ha borrado (la base de datos pone receta a null). */
    public function isRecetaBorrada(): bool
    {
        return $this->receta === null && $this->deReceta;
    }

    /** Copia para otro menú («copiar la semana anterior»). */
    public function copiar(): self
    {
        $copia = (new self())->setDia($this->dia)->setMomento($this->momento)->setRaciones($this->raciones);
        $copia->receta = $this->receta;
        $copia->titulo = $this->titulo;
        $copia->deReceta = $this->deReceta;

        return $copia;
    }

    #[Assert\Callback]
    public function validarContenido(ExecutionContextInterface $context): void
    {
        if ($this->receta === null && ($this->titulo === null || $this->titulo === '')) {
            $context->buildViolation('Elige una receta o escribe qué vais a comer.')
                ->atPath('receta')
                ->addViolation();
        }
    }
}
