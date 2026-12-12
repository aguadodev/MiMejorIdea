<?php

namespace App\Form;

use App\Entity\Ingrediente;
use App\Repository\IngredienteRepository;
use Symfony\Component\Form\AbstractType;
use App\Enum\Pasillo;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IngredienteType extends AbstractType
{
    public function __construct(private readonly IngredienteRepository $repository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, [
                'attr' => ['maxlength' => Ingrediente::MAX_LONGITUD, 'autofocus' => true],
                'help' => 'En singular y sin marca: «Tomate», «Queso para gratinar».',
                'empty_data' => '',
            ])
            ->add('notas', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 3],
                'help' => 'Visibles para todos: variedades, sustitutos, dónde comprarlo...',
            ])
        ;

        // Solo lo decide el administrador (el alta de ingredientes es de cualquiera)
        if ($options['administrador']) {
            $builder->add('basico', CheckboxType::class, [
                'label' => 'Básico de despensa',
                'required' => false,
                'help' => 'Lo que casi todo el mundo tiene en casa (sal, agua, aceite...). «¿Qué cocino?» no lo cuenta entre lo que falta y no se añade a la lista de la compra.',
            ]);
            $builder->add('pasillo', EnumType::class, [
                'class' => Pasillo::class,
                'choice_label' => fn (Pasillo $p) => $p->label(),
                'label' => 'Pasillo del súper',
                'placeholder' => 'Otros',
                'required' => false,
                'help' => 'Para agrupar la lista de la compra.',
            ]);
        }

        // La restricción única de la base de datos distingue mayúsculas en
        // algunos motores: "tomate" y "Tomate" serían dos ingredientes.
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            /** @var Ingrediente $ingrediente */
            $ingrediente = $event->getData();
            $nombre = (string) $ingrediente->getNombre();
            if ($nombre === '') {
                return;
            }
            $existente = $this->repository->findOneByNombreNormalizado($nombre);
            if ($existente !== null && $existente->getId() !== $ingrediente->getId()) {
                $event->getForm()->get('nombre')->addError(new FormError(sprintf('Ya existe el ingrediente «%s».', $existente->getNombre())));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Ingrediente::class,
            'administrador' => false,
        ]);
        $resolver->setAllowedTypes('administrador', 'bool');
    }
}
