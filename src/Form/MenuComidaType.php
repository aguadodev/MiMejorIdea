<?php

namespace App\Form;

use App\Entity\Menu;
use App\Entity\MenuComida;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\MenuMomento;
use App\Repository\RecetaRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Añadir una comida al menú: una receta (de las que ve el usuario, con
 * autocompletado) o un texto libre.
 */
class MenuComidaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Menu $menu */
        $menu = $options['menu'];
        $dias = [];
        foreach (Menu::DIAS as $i => $nombre) {
            $dias[$nombre . ' ' . $menu->getFecha($i)?->format('j/m')] = $i;
        }

        $builder
            ->add('dia', ChoiceType::class, [
                'label' => 'Día',
                'choices' => $dias,
            ])
            ->add('momento', EnumType::class, [
                'class' => MenuMomento::class,
                'choice_label' => fn (MenuMomento $m) => $m->label(),
                'label' => 'Momento',
            ])
            ->add('receta', EntityType::class, [
                'class' => Receta::class,
                'query_builder' => function (RecetaRepository $repo) use ($options) {
                    $qb = $repo->createQueryBuilder('r')->orderBy('r.titulo', 'ASC');
                    RecetaRepository::filtrarVisibles($qb, 'r', $options['usuario']);

                    return $qb;
                },
                'choice_label' => 'titulo',
                'group_by' => fn (Receta $r) => $r->getTipo()?->label() ?? 'Sin tipo',
                'label' => 'Receta',
                'placeholder' => 'Elige una receta...',
                'required' => false,
                'autocomplete' => true,
            ])
            ->add('titulo', TextType::class, [
                'label' => 'O escribe qué',
                'required' => false,
                'attr' => ['placeholder' => 'Sobras, comer fuera...', 'maxlength' => 255],
            ])
            ->add('raciones', IntegerType::class, [
                'label' => 'Raciones',
                'required' => false,
                'attr' => ['min' => 1, 'max' => 100, 'placeholder' => (string) $menu->getComensales()],
                'help' => 'Vacío: ' . $menu->getComensales() . ' (los comensales).',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => MenuComida::class, 'usuario' => null]);
        $resolver->setRequired('menu');
        $resolver->setAllowedTypes('menu', Menu::class);
        $resolver->setAllowedTypes('usuario', ['null', User::class]);
    }
}
