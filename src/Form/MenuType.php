<?php

namespace App\Form;

use App\Entity\Menu;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MenuType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('semana', DateType::class, [
                'label' => 'Semana',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'help' => 'Cualquier día de la semana: el menú va de lunes a domingo.',
            ])
            ->add('comensales', IntegerType::class, [
                'label' => 'Comensales',
                'attr' => ['min' => 1, 'max' => 50],
                'help' => 'Raciones de cada comida, salvo que indiques otras al añadirla.',
            ])
            ->add('notas', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 3],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Menu::class]);
    }
}
