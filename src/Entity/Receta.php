<?php

namespace App\Entity;

use App\Enum\RecetaTipo;
use App\Enum\Unidad;
use App\Enum\Visibilidad;
use App\Repository\RecetaRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Receta de cocina: ingredientes con cantidades, elaboración, etiquetas y
 * enlaces. Ver doc/COCINA.md.
 */
#[ORM\Entity(repositoryClass: RecetaRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_receta_titulo', columns: ['titulo'])]
class Receta
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'El título es obligatorio.')]
    #[Assert\Length(max: 255)]
    private ?string $titulo = null;

    /** Autor y propietario de la receta. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 20, nullable: true, enumType: RecetaTipo::class)]
    private ?RecetaTipo $tipo = null;

    /** Raciones para las que están pensadas las cantidades. */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 1, max: 100)]
    private ?int $raciones = null;

    /** Minutos de preparación. */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 0, max: 10000)]
    private ?int $tiempoPreparacion = null;

    /** Minutos de cocción u horno. */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 0, max: 10000)]
    private ?int $tiempoCoccion = null;

    /** De 1 (muy fácil) a 5 (muy difícil). */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 1, max: 5)]
    private ?int $dificultad = null;

    #[ORM\Column(length: 20, enumType: Visibilidad::class)]
    private Visibilidad $visibilidad = Visibilidad::PRIVADO;

    /** Pasos de la elaboración (HTML saneado). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $elaboracion = null;

    /** Notas privadas del autor (HTML saneado). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notas = null;

    /** @var Collection<int, RecetaIngrediente> */
    #[ORM\OneToMany(targetEntity: RecetaIngrediente::class, mappedBy: 'receta', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['posicion' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Valid]
    private Collection $lineas;

    /** @var Collection<int, RecetaEnlace> */
    #[ORM\OneToMany(targetEntity: RecetaEnlace::class, mappedBy: 'receta', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    #[Assert\Valid]
    private Collection $enlaces;

    /** @var Collection<int, RecetaEtiqueta> */
    #[ORM\ManyToMany(targetEntity: RecetaEtiqueta::class, cascade: ['persist'])]
    #[ORM\JoinTable(name: 'receta_receta_etiqueta')]
    #[ORM\OrderBy(['nombre' => 'ASC'])]
    private Collection $etiquetas;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->lineas = new ArrayCollection();
        $this->enlaces = new ArrayCollection();
        $this->etiquetas = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function __toString(): string
    {
        return (string) $this->titulo;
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

    public function getTitulo(): ?string
    {
        return $this->titulo;
    }

    public function setTitulo(?string $titulo): static
    {
        $this->titulo = $titulo;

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

    public function esPropietario(?User $user): bool
    {
        return $user !== null && $this->user !== null && $this->user->getId() === $user->getId();
    }

    public function getTipo(): ?RecetaTipo
    {
        return $this->tipo;
    }

    public function setTipo(?RecetaTipo $tipo): static
    {
        $this->tipo = $tipo;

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

    public function getTiempoPreparacion(): ?int
    {
        return $this->tiempoPreparacion;
    }

    public function setTiempoPreparacion(?int $minutos): static
    {
        $this->tiempoPreparacion = $minutos;

        return $this;
    }

    public function getTiempoCoccion(): ?int
    {
        return $this->tiempoCoccion;
    }

    public function setTiempoCoccion(?int $minutos): static
    {
        $this->tiempoCoccion = $minutos;

        return $this;
    }

    /** Minutos en total, o null si no se ha indicado ningún tiempo. */
    public function getTiempoTotal(): ?int
    {
        if ($this->tiempoPreparacion === null && $this->tiempoCoccion === null) {
            return null;
        }

        return ($this->tiempoPreparacion ?? 0) + ($this->tiempoCoccion ?? 0);
    }

    public function getDificultad(): ?int
    {
        return $this->dificultad;
    }

    public function setDificultad(?int $dificultad): static
    {
        $this->dificultad = $dificultad;

        return $this;
    }

    public function getVisibilidad(): Visibilidad
    {
        return $this->visibilidad;
    }

    public function setVisibilidad(Visibilidad $visibilidad): static
    {
        $this->visibilidad = $visibilidad;

        return $this;
    }

    /** Visible para otros usuarios registrados (compartida o pública). */
    public function esCompartida(): bool
    {
        return $this->visibilidad !== Visibilidad::PRIVADO;
    }

    /** Visible también para visitantes sin registrar. */
    public function esPublica(): bool
    {
        return $this->visibilidad === Visibilidad::PUBLICO;
    }

    public function getElaboracion(): ?string
    {
        return $this->elaboracion;
    }

    public function setElaboracion(?string $elaboracion): static
    {
        $this->elaboracion = $elaboracion;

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
     * Ingredientes de la receta con su cantidad.
     *
     * @return Collection<int, RecetaIngrediente>
     */
    public function getLineas(): Collection
    {
        return $this->lineas;
    }

    public function addLinea(RecetaIngrediente $linea): static
    {
        if (!$this->lineas->contains($linea)) {
            $this->lineas->add($linea);
            $linea->setReceta($this);
        }

        return $this;
    }

    public function removeLinea(RecetaIngrediente $linea): static
    {
        if ($this->lineas->removeElement($linea) && $linea->getReceta() === $this) {
            $linea->setReceta(null);
        }

        return $this;
    }

    /**
     * Añade un ingrediente (atajo para código y pruebas).
     */
    public function addIngrediente(Ingrediente $ingrediente, ?string $cantidad = null, ?Unidad $unidad = null, ?string $nota = null): static
    {
        $linea = (new RecetaIngrediente())
            ->setIngrediente($ingrediente)
            ->setCantidad($cantidad)
            ->setUnidad($unidad)
            ->setNota($nota)
            ->setPosicion($this->lineas->count());

        return $this->addLinea($linea);
    }

    /**
     * Ingredientes distintos que usa la receta (sin cantidades).
     *
     * @return Ingrediente[]
     */
    public function getIngredientes(): array
    {
        $ingredientes = [];
        foreach ($this->lineas as $linea) {
            if ($ingrediente = $linea->getIngrediente()) {
                $ingredientes[spl_object_id($ingrediente)] = $ingrediente;
            }
        }

        return array_values($ingredientes);
    }

    /**
     * Añade un sustituto de la última línea principal («o bien…»).
     */
    public function addAlternativa(Ingrediente $ingrediente, ?string $cantidad = null, ?Unidad $unidad = null, ?string $nota = null): static
    {
        $this->addIngrediente($ingrediente, $cantidad, $unidad, $nota);
        $this->lineas->last()->setAlternativa(true);
        $this->renumerarLineas();

        return $this;
    }

    /**
     * Numera las líneas en el orden en que están (tras editar el formulario)
     * y enlaza cada alternativa con la línea principal anterior. Una
     * alternativa sin principal delante pasa a ser principal. Las
     * alternativas heredan si la principal es opcional.
     */
    public function renumerarLineas(): void
    {
        $posicion = 0;
        $principal = null;
        foreach ($this->lineas as $linea) {
            $linea->setPosicion($posicion++);
            if ($linea->isAlternativa() && $principal !== null) {
                $linea->setAlternativaDe($principal)->setOpcional($principal->isOpcional());
            } else {
                $linea->setAlternativaDe(null);
                $principal = $linea;
            }
        }
    }

    /**
     * Líneas agrupadas: cada principal con sus sustitutos, en orden.
     *
     * @return list<array{principal: RecetaIngrediente, alternativas: list<RecetaIngrediente>}>
     */
    public function getGruposLineas(): array
    {
        $grupos = [];
        $indice = [];
        foreach ($this->lineas as $linea) {
            $principal = $linea->getAlternativaDe();
            if ($principal !== null && isset($indice[spl_object_id($principal)])) {
                $grupos[$indice[spl_object_id($principal)]]['alternativas'][] = $linea;
                continue;
            }
            $indice[spl_object_id($linea)] = \count($grupos);
            $grupos[] = ['principal' => $linea, 'alternativas' => []];
        }

        return $grupos;
    }

    /**
     * @return Collection<int, RecetaEnlace>
     */
    public function getEnlaces(): Collection
    {
        return $this->enlaces;
    }

    /**
     * Enlaces de vídeo de YouTube (se incrustan en la ficha).
     *
     * @return RecetaEnlace[]
     */
    public function getVideosYoutube(): array
    {
        return array_values($this->enlaces->filter(fn (RecetaEnlace $e) => $e->getYoutubeId() !== null)->toArray());
    }

    /**
     * Resto de enlaces (receta original, otros...).
     *
     * @return RecetaEnlace[]
     */
    public function getOtrosEnlaces(): array
    {
        return array_values($this->enlaces->filter(fn (RecetaEnlace $e) => $e->getYoutubeId() === null)->toArray());
    }

    public function addEnlace(RecetaEnlace $enlace): static
    {
        if (!$this->enlaces->contains($enlace)) {
            $this->enlaces->add($enlace);
            $enlace->setReceta($this);
        }

        return $this;
    }

    public function removeEnlace(RecetaEnlace $enlace): static
    {
        if ($this->enlaces->removeElement($enlace) && $enlace->getReceta() === $this) {
            $enlace->setReceta(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, RecetaEtiqueta>
     */
    public function getEtiquetas(): Collection
    {
        return $this->etiquetas;
    }

    /**
     * Etiquetas que ve ese usuario: solo las suyas, porque son una
     * clasificación privada (ver doc/ETIQUETAS.md). Sin usuario, ninguna.
     *
     * @return list<RecetaEtiqueta>
     */
    public function getEtiquetasDe(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return array_values($this->etiquetas->filter(
            fn (RecetaEtiqueta $etiqueta) => $etiqueta->getUser()?->getId() === $user->getId()
        )->toArray());
    }

    /**
     * Sustituye las etiquetas (lo usa el formulario).
     *
     * @param iterable<RecetaEtiqueta> $etiquetas
     */
    public function setEtiquetas(iterable $etiquetas): static
    {
        $this->etiquetas->clear();
        foreach ($etiquetas as $etiqueta) {
            $this->addEtiqueta($etiqueta);
        }

        return $this;
    }

    public function addEtiqueta(RecetaEtiqueta $etiqueta): static
    {
        if (!$this->etiquetas->contains($etiqueta)) {
            $this->etiquetas->add($etiqueta);
        }

        return $this;
    }

    public function removeEtiqueta(RecetaEtiqueta $etiqueta): static
    {
        $this->etiquetas->removeElement($etiqueta);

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
