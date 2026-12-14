<?php

namespace App\Form;

use App\Dto\Checkout;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CheckoutType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nome', TextType::class, [
                'label' => 'Nome completo',
                'attr' => [
                    'placeholder' => 'Seu nome completo',
                    'autocomplete' => 'name',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'E-mail',
                'attr' => [
                    'placeholder' => 'voce@exemplo.com',
                    'autocomplete' => 'email',
                ],
            ])
            ->add('telefone', TelType::class, [
                'label' => 'Telefone',
                'attr' => [
                    'placeholder' => '(00) 00000-0000',
                    'autocomplete' => 'tel',
                ],
            ])
            ->add('cpf', TextType::class, [
                'label' => 'CPF',
                'attr' => [
                    'placeholder' => '000.000.000-00',
                    'inputmode' => 'numeric',
                ],
            ])
            ->add('cep', TextType::class, [
                'label' => 'CEP',
                'attr' => [
                    'placeholder' => '00000-000',
                    'autocomplete' => 'postal-code',
                    'inputmode' => 'numeric',
                ],
            ])
            ->add('logradouro', TextType::class, [
                'label' => 'Logradouro',
                'attr' => [
                    'placeholder' => 'Rua, avenida, etc.',
                    'autocomplete' => 'address-line1',
                ],
            ])
            ->add('numero', TextType::class, [
                'label' => 'Número',
                'attr' => [
                    'placeholder' => '123',
                    'inputmode' => 'numeric',
                ],
            ])
            ->add('complemento', TextType::class, [
                'label' => 'Complemento',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Apartamento, bloco... (opcional)',
                    'autocomplete' => 'address-line2',
                ],
            ])
            ->add('bairro', TextType::class, [
                'label' => 'Bairro',
                'attr' => [
                    'placeholder' => 'Seu bairro',
                    'autocomplete' => 'address-level3',
                ],
            ])
            ->add('cidade', TextType::class, [
                'label' => 'Cidade',
                'attr' => [
                    'placeholder' => 'Sua cidade',
                    'autocomplete' => 'address-level2',
                ],
            ])
            ->add('uf', ChoiceType::class, [
                'label' => 'UF',
                'placeholder' => 'Selecione',
                'choices' => array_combine(Checkout::UFS, Checkout::UFS),
                'attr' => ['autocomplete' => 'address-level1'],
            ])
            ->add('formaPagamento', ChoiceType::class, [
                'label' => 'Forma de pagamento',
                'choices' => array_flip(Checkout::FORMAS_PAGAMENTO),
                'expanded' => true,
                'multiple' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Checkout::class,
        ]);
    }
}
