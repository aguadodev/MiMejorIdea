<?php

namespace App\Form;

use App\Entity\User;
use App\Enum\Funcionalidad;
use App\Repository\UserRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Alta y edición de usuarios por el administrador.
 *
 * - La contraseña no se guarda tal cual: el controlador cifra «plainPassword».
 *   En edición es opcional (vacía = no se cambia).
 * - «administrador» no está mapeado: el controlador ajusta los roles.
 * - Editando su propia cuenta, el administrador no puede quitarse el rol ni
 *   desactivarse (así nunca se queda la aplicación sin administrador).
 */
class UserType extends AbstractType
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $nueva = $options['nueva'];
        $propia = $options['propia'];

        $builder
            ->add('email', EmailType::class, [
                'label' => 'Correo electrónico',
                'help' => 'Es con lo que inicia sesión.',
                'empty_data' => '',
                'constraints' => [new NotBlank(message: 'Indica el correo electrónico.'), new Email(message: 'El correo electrónico no es válido.')],
            ])
            ->add('username', TextType::class, [
                'label' => 'Nombre de usuario',
                'required' => false,
                'help' => 'Opcional. Letras, números, «.» y «_», de 3 a 20 caracteres.',
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => $nueva,
                'first_options' => [
                    'label' => $nueva ? 'Contraseña' : 'Nueva contraseña',
                    'help' => $nueva ? 'Al menos 8 caracteres.' : 'Déjala vacía para no cambiarla. Al menos 8 caracteres.',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'Repite la contraseña',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'invalid_message' => 'Las contraseñas no coinciden.',
                'constraints' => array_merge(
                    $nueva ? [new NotBlank(message: 'Indica una contraseña.')] : [],
                    [new Length(min: 8, max: 4096, minMessage: 'La contraseña debe tener al menos {{ limit }} caracteres.')],
                ),
            ])
            ->add('administrador', CheckboxType::class, [
                'label' => 'Administrador',
                'help' => $propia ? 'No puedes quitarte el rol de administrador a ti mismo.' : 'Puede ver, editar y borrar el contenido de todos y gestionar usuarios.',
                'mapped' => false,
                'required' => false,
                'disabled' => $propia,
                'data' => $options['administrador'],
            ])
            ->add('enabled', CheckboxType::class, [
                'label' => 'Cuenta activa',
                'help' => $propia ? 'No puedes desactivar tu propia cuenta.' : 'Si se desactiva no puede iniciar sesión y, si la tiene abierta, se le cierra.',
                'required' => false,
                'disabled' => $propia,
            ])
            ->add('isVerified', CheckboxType::class, [
                'label' => 'Correo verificado',
                'help' => 'Sin verificar no puede iniciar sesión.',
                'required' => false,
            ])
            ->add('funcionalidades', EnumType::class, [
                'class' => Funcionalidad::class,
                'label' => 'Intereses',
                'help' => 'Lo que ve en el menú y en su panel de control. El propio usuario puede cambiarlo.',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'choice_label' => fn (Funcionalidad $f) => $f->label(),
            ])
        ;

        // El correo es único sin distinguir mayúsculas
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $user = $event->getData();
            $campo = $event->getForm()->get('email');
            if ($user instanceof User && $campo->isValid() && $this->users->emailEnUso((string) $user->getEmail(), $user)) {
                $campo->addError(new FormError('Ya hay otro usuario con este correo electrónico.'));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'nueva' => false,
            'propia' => false,
            'administrador' => false,
        ]);
        $resolver->setAllowedTypes('nueva', 'bool');
        $resolver->setAllowedTypes('propia', 'bool');
        $resolver->setAllowedTypes('administrador', 'bool');
    }
}
