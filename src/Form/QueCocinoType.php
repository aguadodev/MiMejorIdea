<?php

namespace App\Form;

use App\Enum\RecetaTipo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * «¿Qué cocino?» con lo que tengo en casa (por GET, para poder guardar el enlace).
 */
class QueCocinoType extends AbstractType
{
    public const FALTAN_CUALQUIERA = '';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tengo', ChoiceType::class, [
                'label' => 'Tengo en casa',
                'choices' => array_flip($options['ingredientes']),
                'multiple' => true,
                'required' => false,
                'autocomplete' => true,
                'attr' => ['placeholder' => 'Escribe y elige ingredientes...'],
            ])
            ->add('faltan', ChoiceType::class, [
                'label' => 'Que me falten',
                'choices' => [
                    'Da igual cuántos' => self::FALTAN_CUALQUIERA,
                    'Ninguno: lo tengo todo' => '0',
                    'Como mucho 1' => '1',
                    'Como mucho 2' => '2',
                    'Como mucho 3' => '3',
                ],
                'required' => false,
                'placeholder' => false,
            ])
            ->add('tipo', EnumType::class, [
                'class' => RecetaTipo::class,
                'choice_label' => fn (RecetaTipo $tipo) => $tipo->label(),
                'label' => 'Tipo de plato',
                'placeholder' => 'Todos',
                'required' => false,
            ])
            ->add('tiempoMax', ChoiceType::class, [
                'label' => 'Tiempo máximo',
                'choices' => ['15 min' => 15, '30 min' => 30, '45 min' => 45, '1 hora' => 60, '1 h 30 min' => 90, '2 horas' => 120],
                'placeholder' => 'Sin límite',
                'required' => false,
            ])
            ->add('basicos', CheckboxType::class, [
                'label' => 'Contar también los básicos de despensa',
                'help' => 'Si no lo marcas, se da por hecho que tienes sal, agua, aceite...',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
            'ingredientes' => [],
        ]);
        $resolver->setAllowedTypes('ingredientes', 'array');
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
