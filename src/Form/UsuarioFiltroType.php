<?php

namespace App\Form;

use App\Repository\UserRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Filtros del listado de usuarios (por GET).
 */
class UsuarioFiltroType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', SearchType::class, [
                'label' => 'Buscar',
                'required' => false,
                'attr' => ['placeholder' => 'Correo o nombre de usuario...'],
            ])
            ->add('estado', ChoiceType::class, [
                'label' => 'Mostrar',
                'choices' => [
                    'Todos' => UserRepository::ESTADO_TODOS,
                    'Activos' => UserRepository::ESTADO_ACTIVOS,
                    'Desactivados' => UserRepository::ESTADO_DESACTIVADOS,
                    'Sin verificar el correo' => UserRepository::ESTADO_SIN_VERIFICAR,
                    'Administradores' => UserRepository::ESTADO_ADMINISTRADORES,
                ],
                'required' => false,
                'placeholder' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
