<?php

namespace App\Form;

use App\Entity\User;
use App\Enum\Funcionalidad;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * «Mis intereses»: funcionalidades que el usuario quiere ver en su menú y panel.
 */
class InteresesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('funcionalidades', EnumType::class, [
            'class' => Funcionalidad::class,
            'label' => false,
            'multiple' => true,
            'expanded' => true,
            'required' => false,
            'choice_label' => fn (Funcionalidad $f) => $f->label(),
            'choice_attr' => fn (Funcionalidad $f) => ['data-descripcion' => $f->descripcion()],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'action' => '',
        ]);
    }
}
