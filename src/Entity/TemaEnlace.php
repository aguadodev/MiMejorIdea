<?php

namespace App\Entity;

use App\Enum\TemaEnlaceTipo;
use App\Repository\TemaEnlaceRepository;
use App\Util\YouTube;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Enlace externo asociado a un tema: vídeo de referencia, página de acordes,
 * partitura, tablatura, grabación...
 */
#[ORM\Entity(repositoryClass: TemaEnlaceRepository::class)]
class TemaEnlace
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'enlaces')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tema $tema = null;

    #[ORM\Column(length: 20, enumType: TemaEnlaceTipo::class)]
    private TemaEnlaceTipo $tipo = TemaEnlaceTipo::VIDEO;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank(message: 'Indica la dirección del enlace.')]
    #[Assert\Length(max: 500)]
    #[Assert\Url(protocols: ['http', 'https'], requireTld: true, message: 'La dirección no es válida.')]
    private ?string $url = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $descripcion = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTema(): ?Tema
    {
        return $this->tema;
    }

    public function setTema(?Tema $tema): static
    {
        $this->tema = $tema;

        return $this;
    }

    public function getTipo(): TemaEnlaceTipo
    {
        return $this->tipo;
    }

    public function setTipo(TemaEnlaceTipo $tipo): static
    {
        $this->tipo = $tipo;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url !== null ? trim($url) : null;

        return $this;
    }

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    public function setDescripcion(?string $descripcion): static
    {
        $this->descripcion = $descripcion;

        return $this;
    }

    /**
     * Identificador del vídeo si la URL es de YouTube; null en otro caso.
     */
    public function getYoutubeId(): ?string
    {
        return YouTube::id($this->url);
    }

    /**
     * Texto que se muestra para el enlace: la descripción o, si no hay, el dominio.
     */
    public function getEtiquetaVisible(): string
    {
        return YouTube::etiqueta($this->url, $this->descripcion);
    }
}
