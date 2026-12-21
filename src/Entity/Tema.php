<?php

namespace App\Entity;

use App\Enum\TemaEnlaceTipo;
use App\Enum\TemaEstado;
use App\Enum\Visibilidad;
use App\Repository\TemaRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Tema musical del cancionero personal de un usuario.
 */
#[ORM\Entity(repositoryClass: TemaRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_tema_titulo', columns: ['titulo'])]
class Tema
{
    /** Tonalidades que se ofrecen en formularios y filtros. */
    public const TONALIDADES = [
        'C', 'C#', 'Db', 'D', 'D#', 'Eb', 'E', 'F', 'F#', 'Gb', 'G', 'G#', 'Ab', 'A', 'A#', 'Bb', 'B',
        'Cm', 'C#m', 'Dm', 'D#m', 'Ebm', 'Em', 'Fm', 'F#m', 'Gm', 'G#m', 'Am', 'A#m', 'Bbm', 'Bm',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'El título es obligatorio.')]
    #[Assert\Length(max: 255)]
    private ?string $titulo = null;

    /** Autor original o intérprete de referencia. */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $autor = null;

    /** Año de publicación del tema. */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 1000, max: 2100)]
    private ?int $anio = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Assert\Choice(choices: self::TONALIDADES)]
    private ?string $tonalidad = null;

    /** Traste de la cejilla (0 = sin cejilla). */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 0, max: 12)]
    private ?int $cejilla = null;

    /** Tempo en pulsaciones por minuto. */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 20, max: 300)]
    private ?int $tempo = null;

    /** De 1 (fácil) a 5 (muy difícil). */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    #[Assert\Range(min: 1, max: 5)]
    private ?int $dificultad = null;

    #[ORM\Column(length: 20, enumType: TemaEstado::class)]
    private TemaEstado $estado = TemaEstado::POR_APRENDER;

    #[ORM\Column(length: 20, enumType: Visibilidad::class)]
    private Visibilidad $visibilidad = Visibilidad::PRIVADO;

    /** Adaptación propia: letra, estructura y acordes (HTML saneado). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $adaptacion = null;

    /** Historia del tema, anotaciones personales... (HTML saneado). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notas = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $propietario = null;

    /** @var Collection<int, TemaEnlace> */
    #[ORM\OneToMany(targetEntity: TemaEnlace::class, mappedBy: 'tema', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    #[Assert\Valid]
    private Collection $enlaces;

    /** @var Collection<int, TemaEtiqueta> */
    #[ORM\ManyToMany(targetEntity: TemaEtiqueta::class, cascade: ['persist'])]
    #[ORM\JoinTable(name: 'tema_tema_etiqueta')]
    #[ORM\OrderBy(['nombre' => 'ASC'])]
    private Collection $etiquetas;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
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
    public function marcarActualizado(): void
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

    public function getAutor(): ?string
    {
        return $this->autor;
    }

    public function setAutor(?string $autor): static
    {
        $this->autor = $autor;

        return $this;
    }

    public function getTonalidad(): ?string
    {
        return $this->tonalidad;
    }

    public function setTonalidad(?string $tonalidad): static
    {
        $this->tonalidad = $tonalidad;

        return $this;
    }

    public function getCejilla(): ?int
    {
        return $this->cejilla;
    }

    public function setCejilla(?int $cejilla): static
    {
        $this->cejilla = $cejilla;

        return $this;
    }

    public function getAnio(): ?int
    {
        return $this->anio;
    }

    public function setAnio(?int $anio): static
    {
        $this->anio = $anio;

        return $this;
    }

    public function getTempo(): ?int
    {
        return $this->tempo;
    }

    public function setTempo(?int $tempo): static
    {
        $this->tempo = $tempo;

        return $this;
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

    public function getEstado(): TemaEstado
    {
        return $this->estado;
    }

    public function setEstado(TemaEstado $estado): static
    {
        $this->estado = $estado;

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

    /** Visible para otros usuarios registrados (compartido o público). */
    public function esCompartido(): bool
    {
        return $this->visibilidad !== Visibilidad::PRIVADO;
    }

    /** Visible también para visitantes sin registrar. */
    public function esPublico(): bool
    {
        return $this->visibilidad === Visibilidad::PUBLICO;
    }

    public function getAdaptacion(): ?string
    {
        return $this->adaptacion;
    }

    public function setAdaptacion(?string $adaptacion): static
    {
        $this->adaptacion = $adaptacion;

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

    public function getPropietario(): ?User
    {
        return $this->propietario;
    }

    public function setPropietario(?User $propietario): static
    {
        $this->propietario = $propietario;

        return $this;
    }

    public function esPropietario(?User $user): bool
    {
        return $user !== null && $this->propietario !== null
            && $this->propietario->getId() === $user->getId();
    }

    /**
     * @return Collection<int, TemaEnlace>
     */
    public function getEnlaces(): Collection
    {
        return $this->enlaces;
    }

    /**
     * Enlaces de vídeo de YouTube (se incrustan en la ficha del tema).
     *
     * @return TemaEnlace[]
     */
    public function getVideosYoutube(): array
    {
        return array_values($this->enlaces->filter(
            fn (TemaEnlace $e) => $e->getYoutubeId() !== null
        )->toArray());
    }

    /**
     * Resto de enlaces (partituras, acordes, vídeos que no son de YouTube...).
     *
     * @return TemaEnlace[]
     */
    public function getOtrosEnlaces(): array
    {
        return array_values($this->enlaces->filter(
            fn (TemaEnlace $e) => $e->getYoutubeId() === null
        )->toArray());
    }

    public function addEnlace(TemaEnlace $enlace): static
    {
        if (!$this->enlaces->contains($enlace)) {
            $this->enlaces->add($enlace);
            $enlace->setTema($this);
        }

        return $this;
    }

    public function removeEnlace(TemaEnlace $enlace): static
    {
        if ($this->enlaces->removeElement($enlace) && $enlace->getTema() === $this) {
            $enlace->setTema(null);
        }

        return $this;
    }

    public function contarEnlaces(TemaEnlaceTipo $tipo): int
    {
        return $this->enlaces->filter(fn (TemaEnlace $e) => $e->getTipo() === $tipo)->count();
    }

    /**
     * @return Collection<int, TemaEtiqueta>
     */
    public function getEtiquetas(): Collection
    {
        return $this->etiquetas;
    }

    /**
     * Etiquetas que ve ese usuario: solo las suyas, porque son una
     * clasificación privada (ver doc/ETIQUETAS.md). Sin usuario, ninguna.
     *
     * @return list<TemaEtiqueta>
     */
    public function getEtiquetasDe(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return array_values($this->etiquetas->filter(
            fn (TemaEtiqueta $etiqueta) => $etiqueta->getUser()?->getId() === $user->getId()
        )->toArray());
    }

    /**
     * Sustituye las etiquetas (lo usa el formulario).
     *
     * @param iterable<TemaEtiqueta> $etiquetas
     */
    public function setEtiquetas(iterable $etiquetas): static
    {
        $this->etiquetas->clear();
        foreach ($etiquetas as $etiqueta) {
            $this->addEtiqueta($etiqueta);
        }

        return $this;
    }

    public function addEtiqueta(TemaEtiqueta $etiqueta): static
    {
        if (!$this->etiquetas->contains($etiqueta)) {
            $this->etiquetas->add($etiqueta);
        }

        return $this;
    }

    public function removeEtiqueta(TemaEtiqueta $etiqueta): static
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
