<?php

namespace App\Entity;

use App\Repository\LocationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LocationRepository::class)]
class Location
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public const MAX_NOMBRE = 80;

    /**
     * Nombre propio («Casa de la abuela», «Gimnasio»...). Es privado: solo lo
     * ve el dueño (etiquetaPara). __toString() no lo incluye porque es lo que
     * ven los demás usuarios en los viajes y los correos.
     */
    #[ORM\Column(length: self::MAX_NOMBRE, nullable: true)]
    #[Assert\Length(max: self::MAX_NOMBRE)]
    private ?string $nombre = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Indica la dirección (escríbela o pulsa en el mapa).')]
    #[Assert\Length(max: 255)]
    private ?string $address = null;

    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: 'Elige el punto en el mapa.')]
    #[Assert\Range(min: -90, max: 90)]
    private ?float $latitude = null;

    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: 'Elige el punto en el mapa.')]
    #[Assert\Range(min: -180, max: 180)]
    private ?float $longitude = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $street = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $state = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $postcode = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $country = null;

    #[ORM\ManyToOne]
    private ?User $user = null;


    public function __toString(): string
    {
        // @TODO Mejorar toString: Añadir campo etiqueta para mostrar?
        // «Calle, Ciudad» con lo que haya; si no hay ninguna, la dirección completa
        $partes = array_filter([$this->street, $this->city], fn (?string $p) => $p !== null && trim($p) !== '');

        return $partes !== [] ? implode(', ', $partes) : (string) $this->address;
    }

    /**
     * Cómo se le muestra la localización a un usuario: con su nombre propio
     * si es el dueño y le ha puesto uno; si no, «Calle, Ciudad».
     */
    public function etiquetaPara(?User $user): string
    {
        return $this->nombre !== null && $this->esDe($user) ? $this->nombre : (string) $this;
    }

    /**
     * Texto de la opción en los desplegables de perfil y viaje, que solo
     * ofrecen localizaciones del propio usuario (o sin dueño): nombre propio
     * y dirección.
     */
    public static function etiquetaOpcion(self $location): string
    {
        return $location->nombre !== null && $location->user !== null
            ? $location->nombre . ' — ' . $location->address
            : (string) $location->address;
    }

    public function esDe(?User $user): bool
    {
        return $user !== null && $this->user !== null && $this->user->getId() === $user->getId();
    }

    // -----------------------
    // Getters / Setters
    // -----------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(?string $nombre): self
    {
        $nombre = $nombre === null ? null : trim(preg_replace('/\s+/u', ' ', $nombre));
        $this->nombre = $nombre === '' ? null : $nombre;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): self
    {
        $this->address = $address;
        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): self
    {
        $this->latitude = $latitude;
        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;
        return $this;
    }

    public function getStreet(): ?string
    {
        return $this->street;
    }

    public function setStreet(?string $street): self
    {
        $this->street = $street;
        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): self
    {
        $this->city = $city;
        return $this;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    public function setState(?string $state): self
    {
        $this->state = $state;
        return $this;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    public function setPostcode(?string $postcode): self
    {
        $this->postcode = $postcode;
        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): self
    {
        $this->country = $country;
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
}
