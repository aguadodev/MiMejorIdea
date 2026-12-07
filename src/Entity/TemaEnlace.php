<?php

namespace App\Entity;

use App\Enum\TemaEnlaceTipo;
use App\Repository\TemaEnlaceRepository;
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
     * Identificador del vídeo si la URL es de YouTube (youtube.com/watch?v=,
     * youtu.be/, /shorts/, /embed/, /live/); null en otro caso.
     *
     * Sólo devuelve identificadores con el formato de YouTube (11 caracteres
     * [A-Za-z0-9_-]), por lo que es seguro usarlo para construir el iframe.
     */
    public function getYoutubeId(): ?string
    {
        if ($this->url === null) {
            return null;
        }

        $partes = parse_url($this->url);
        $host = strtolower($partes['host'] ?? '');
        $host = preg_replace('/^(www\.|m\.|music\.)/', '', $host);
        $ruta = $partes['path'] ?? '';
        $id = null;

        if ($host === 'youtu.be') {
            $id = explode('/', ltrim($ruta, '/'))[0] ?? null;
        } elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            if ($ruta === '/watch') {
                parse_str($partes['query'] ?? '', $query);
                $id = \is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (preg_match('#^/(?:shorts|embed|live|v)/([^/?]+)#', $ruta, $m)) {
                $id = $m[1];
            }
        }

        return ($id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) ? $id : null;
    }

    /**
     * Texto que se muestra para el enlace: la descripción o, si no hay, el dominio.
     */
    public function getEtiquetaVisible(): string
    {
        if ($this->descripcion) {
            return $this->descripcion;
        }

        return (string) (parse_url((string) $this->url, \PHP_URL_HOST) ?: $this->url);
    }
}
