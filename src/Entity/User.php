<?php

namespace App\Entity;

use App\Enum\Funcionalidad;
use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
//#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
#[UniqueEntity(fields: ['username'], message: 'No es posible utilizar este nombre de usuari@')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private bool $isVerified = false;

    #[Assert\Regex(
        pattern: '/^[a-zA-Z0-9](?:[a-zA-Z0-9]|[._](?=[a-zA-Z0-9])){1,18}[a-zA-Z0-9]$/',
        message: 'El nombre de usuario solo puede contener letras, números, "." y "_", y debe tener entre 3 y 20 caracteres.'
    )]
    #[ORM\Column(length: 50, nullable: true, unique: true)]
    private ?string $username = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $lastLogin = null;

    #[ORM\Column]
    private ?bool $enabled = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoFilename = null;

    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    private ?PerfilPersonal $perfilPersonal = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $newEmail = null;

    /**
     * Funcionalidades activadas en «Mis intereses» (valores de Funcionalidad).
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $funcionalidades = [];


    public function __construct()
    {
        // Inicializa la fecha creación al momento actual
        $this->createdAt = new \DateTimeImmutable();
        // El nuevo usuario está activo por defecto
        $this->enabled = true;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';
    }

    public function __toString(): string
    {
        return $this->username ?? $this->email;
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * El administrador lo es de toda la aplicación: puede ver, editar y borrar
     * el contenido de cualquier usuario (recetas, temas, localizaciones, viajes...).
     */
    public function esAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->roles, true);
    }

    /**
     * @return list<Funcionalidad> Las activadas, en el orden del enum
     */
    public function getFuncionalidades(): array
    {
        return array_values(array_filter(
            Funcionalidad::cases(),
            fn (Funcionalidad $f) => \in_array($f->value, $this->funcionalidades, true)
        ));
    }

    /**
     * @param iterable<Funcionalidad> $funcionalidades
     */
    public function setFuncionalidades(iterable $funcionalidades): static
    {
        $valores = [];
        foreach ($funcionalidades as $funcionalidad) {
            $valores[] = $funcionalidad->value;
        }
        $this->funcionalidades = array_values(array_unique($valores));

        return $this;
    }

    public function activarFuncionalidad(Funcionalidad $funcionalidad): static
    {
        return $this->setFuncionalidades([...$this->getFuncionalidades(), $funcionalidad]);
    }

    /**
     * Si la funcionalidad aparece en su menú y su panel. El administrador las
     * tiene todas, porque administra toda la aplicación. Acepta el valor como
     * texto para usarlo en Twig: app.user.usa('cocina').
     */
    public function usa(Funcionalidad|string $funcionalidad): bool
    {
        if ($this->esAdmin()) {
            return true;
        }
        $valor = $funcionalidad instanceof Funcionalidad ? $funcionalidad->value : $funcionalidad;

        return \in_array($valor, $this->funcionalidades, true);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function hasUsername(): bool
    {
        return $this->username !== null;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): self
    {
        // Si ya hay username y se intenta borrar → no permitido
        if ($this->username !== null && $username === null) {
            // No hace nada.. o lanza una excepción?
            // throw new \LogicException('No se puede eliminar un nombre de usuario ya asignado.');
        } else {
            $this->username = $username;
        }

        return $this;
    }

    public function anonymize(): void
    {
        $this->username = 'usuario_eliminado_' . $this->id;
        $this->photoFilename = null;
        //$this->estado = UserStatus::DELETED;
        $this->email = null;
        // @TODO Almacenar el email borrado para que no se pueda volver a usar en una cuenta nueva.

    }


    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTime $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getLastLogin(): ?\DateTime
    {
        return $this->lastLogin;
    }

    public function setLastLogin(?\DateTime $lastLogin): static
    {
        $this->lastLogin = $lastLogin;

        return $this;
    }

    public function isEnabled(): ?bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function getPhotoFilename(): ?string
    {
        return $this->photoFilename;
    }

    public function setPhotoFilename(?string $photoFilename): static
    {
        $this->photoFilename = $photoFilename;

        return $this;
    }

    public function getPerfilPersonal(): ?PerfilPersonal
    {
        return $this->perfilPersonal;
    }

    public function setPerfilPersonal(PerfilPersonal $perfilPersonal): static
    {
        // set the owning side of the relation if necessary
        if ($perfilPersonal->getUser() !== $this) {
            $perfilPersonal->setUser($this);
        }

        $this->perfilPersonal = $perfilPersonal;

        return $this;
    }

    public function getNewEmail(): ?string
    {
        return $this->newEmail;
    }

    public function setNewEmail(?string $newEmail): static
    {
        $this->newEmail = $newEmail;

        return $this;
    }
}
