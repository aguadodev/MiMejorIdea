<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Crea un administrador o convierte en administrador a un usuario existente.
 * Pensado para dar de alta el primer administrador de un entorno (p. ej.
 * producción), donde todavía no hay nadie que pueda hacerlo desde la web.
 *
 * La contraseña se pide por teclado sin mostrarla: nunca como argumento,
 * para que no quede en el historial de la consola.
 */
#[AsCommand(
    name: 'app:crear-admin',
    description: 'Crea un administrador o da el rol de administrador a un usuario existente',
)]
final class CrearAdminCommand extends Command
{
    private const LONGITUD_MINIMA = 8;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Correo electrónico del administrador (con él inicia sesión)')
            ->addOption('username', null, InputOption::VALUE_REQUIRED, 'Nombre de usuario (solo al crearlo)')
            ->addOption('cambiar-clave', null, InputOption::VALUE_NONE, 'Si el usuario ya existe, pedir también una contraseña nueva')
            ->setHelp(<<<'TXT'
                Crea el usuario <info>email</info> como administrador, activo y con el correo verificado,
                pidiendo la contraseña dos veces sin mostrarla:

                  <info>php bin/console app:crear-admin admin@mimejoridea.com --username=admin</info>

                Si ya existe, lo convierte en administrador, lo activa y marca su correo como
                verificado, sin tocar su contraseña salvo que se use <info>--cambiar-clave</info>.

                En producción: <info>APP_ENV=prod php bin/console app:crear-admin ...</info>
                TXT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = trim((string) $input->getArgument('email'));

        if (\count($this->validator->validate($email, new Email())) > 0) {
            $io->error(sprintf('«%s» no es un correo electrónico válido.', $email));

            return Command::INVALID;
        }

        $user = $this->users->createQueryBuilder('u')
            ->where('LOWER(u.email) = :email')
            ->setParameter('email', mb_strtolower($email))
            ->getQuery()
            ->getOneOrNullResult();
        $nuevo = $user === null;

        if ($nuevo) {
            $user = (new User())->setEmail($email);
            $user->setUsername($input->getOption('username'));
        } elseif ($input->getOption('username') !== null) {
            $io->warning('El usuario ya existe: se ignora --username (cámbialo desde la gestión de usuarios).');
        }

        if ($nuevo || $input->getOption('cambiar-clave')) {
            if (!$input->isInteractive()) {
                $io->error('Hace falta pedir la contraseña: ejecuta el comando en una consola interactiva (sin -n).');

                return Command::FAILURE;
            }
            $clave = $this->pedirClave($input, $io);
            if ($clave === null) {
                return Command::FAILURE;
            }
            $user->setPassword($this->hasher->hashPassword($user, $clave));
        }

        $user->setRoles(array_values(array_unique([...array_diff($user->getRoles(), ['ROLE_USER']), 'ROLE_ADMIN'])));
        $user->setEnabled(true);
        $user->setIsVerified(true);
        if (!$nuevo) {
            $user->setUpdatedAt(new \DateTime());
        }

        $errores = $this->validator->validate($user);
        if (\count($errores) > 0) {
            foreach ($errores as $error) {
                $io->error(sprintf('%s: %s', $error->getPropertyPath(), $error->getMessage()));
            }

            return Command::INVALID;
        }

        if ($nuevo) {
            $this->em->persist($user);
        }
        $this->em->flush();

        $io->success($nuevo
            ? sprintf('Administrador «%s» creado. Ya puede iniciar sesión con %s.', $user, $user->getEmail())
            : sprintf('«%s» ahora es administrador, con la cuenta activa y el correo verificado.', $user));

        return Command::SUCCESS;
    }

    /** Pide la contraseña dos veces sin mostrarla. Hasta 3 intentos. */
    private function pedirClave(InputInterface $input, SymfonyStyle $io): ?string
    {
        // Oculta lo que se escribe cuando se lee de la consola real. Si la
        // entrada llega de un flujo (los tests), no: en Windows la lectura
        // oculta ignora ese flujo y se quedaría esperando al teclado.
        $oculta = !($input instanceof StreamableInputInterface && $input->getStream() !== null);
        $preguntar = fn (string $texto): string => (string) $io->askQuestion((new Question($texto))->setHidden($oculta));

        for ($intento = 1; $intento <= 3; ++$intento) {
            $clave = $preguntar(sprintf('Contraseña (al menos %d caracteres)', self::LONGITUD_MINIMA));
            if (mb_strlen($clave) < self::LONGITUD_MINIMA) {
                $io->error(sprintf('La contraseña debe tener al menos %d caracteres.', self::LONGITUD_MINIMA));
                continue;
            }
            if ($clave !== $preguntar('Repite la contraseña')) {
                $io->error('Las contraseñas no coinciden.');
                continue;
            }

            return $clave;
        }

        $io->error('Demasiados intentos. No se ha guardado nada.');

        return null;
    }
}
