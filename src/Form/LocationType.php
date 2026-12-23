<?php

namespace App\Form;

use App\Entity\Location;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Crear y editar una localización. La ubicación (dirección y coordenadas) se
 * elige en el mapa (location/_mapa_form); con con_ubicacion = false solo se
 * edita el nombre (localización ya usada en viajes).
 */
class LocationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('nombre', TextType::class, [
            'label' => 'Nombre',
            'required' => false,
            'help' => 'Opcional y privado: solo lo ves tú. Los demás ven «Calle, Ciudad».',
            'attr' => ['maxlength' => Location::MAX_NOMBRE, 'placeholder' => 'Casa de la abuela, Gimnasio...'],
        ]);

        if (!$options['con_ubicacion']) {
            return;
        }

        $builder
            ->add('address', TextType::class, [
                'label' => 'Dirección',
            ])
            ->add('latitude', HiddenType::class)
            ->add('longitude', HiddenType::class)
            ->add('street', HiddenType::class)
            ->add('city', HiddenType::class)
            ->add('state', HiddenType::class)
            ->add('postcode', HiddenType::class)
            ->add('country', HiddenType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Location::class,
            'con_ubicacion' => true,
        ]);
        $resolver->setAllowedTypes('con_ubicacion', 'bool');
    }
}
