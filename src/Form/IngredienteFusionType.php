<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Elige el ingrediente en el que se fusiona otro.
 */
class IngredienteFusionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('destino', ChoiceType::class, [
            'label' => 'Fusionar en',
            'choices' => $options['opciones'],
            'placeholder' => 'Elige el ingrediente que se conserva',
            'constraints' => [new NotBlank(message: 'Elige el ingrediente que se conserva.')],
            'autocomplete' => true,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('opciones');
        $resolver->setAllowedTypes('opciones', 'array');
    }
}
