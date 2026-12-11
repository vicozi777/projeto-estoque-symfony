<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class Checkout
{
    public const FORMAS_PAGAMENTO = [
        'pix' => 'Pix',
        'cartao_credito' => 'Cartão de crédito',
        'boleto' => 'Boleto bancário',
    ];

    public const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS',
        'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC',
        'SP', 'SE', 'TO',
    ];

    #[Assert\NotBlank(message: 'Informe seu nome.')]
    #[Assert\Length(max: 100, maxMessage: 'O nome deve ter no máximo {{ limit }} caracteres.')]
    public ?string $nome = null;

    #[Assert\NotBlank(message: 'Informe seu e-mail.')]
    #[Assert\Email(message: 'Informe um e-mail válido.')]
    #[Assert\Length(max: 180, maxMessage: 'O e-mail deve ter no máximo {{ limit }} caracteres.')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Informe seu telefone.')]
    #[Assert\Length(max: 20, maxMessage: 'O telefone deve ter no máximo {{ limit }} caracteres.')]
    #[Assert\Regex(pattern: '/^[0-9()\s+-]{10,20}$/', message: 'Informe um telefone válido.')]
    public ?string $telefone = null;

    #[Assert\NotBlank(message: 'Informe seu CPF.')]
    #[Assert\Regex(pattern: '/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$/', message: 'Informe um CPF válido.')]
    public ?string $cpf = null;

    #[Assert\NotBlank(message: 'Informe o CEP.')]
    #[Assert\Regex(pattern: '/^\d{5}-?\d{3}$/', message: 'Informe um CEP válido.')]
    public ?string $cep = null;

    #[Assert\NotBlank(message: 'Informe o logradouro.')]
    #[Assert\Length(max: 150, maxMessage: 'O logradouro deve ter no máximo {{ limit }} caracteres.')]
    public ?string $logradouro = null;

    #[Assert\NotBlank(message: 'Informe o número.')]
    #[Assert\Length(max: 20, maxMessage: 'O número deve ter no máximo {{ limit }} caracteres.')]
    public ?string $numero = null;

    #[Assert\Length(max: 100, maxMessage: 'O complemento deve ter no máximo {{ limit }} caracteres.')]
    public ?string $complemento = null;

    #[Assert\NotBlank(message: 'Informe o bairro.')]
    #[Assert\Length(max: 100, maxMessage: 'O bairro deve ter no máximo {{ limit }} caracteres.')]
    public ?string $bairro = null;

    #[Assert\NotBlank(message: 'Informe a cidade.')]
    #[Assert\Length(max: 100, maxMessage: 'A cidade deve ter no máximo {{ limit }} caracteres.')]
    public ?string $cidade = null;

    #[Assert\NotBlank(message: 'Informe a UF.')]
    #[Assert\Choice(choices: self::UFS, message: 'Selecione uma UF válida.')]
    public ?string $uf = null;

    #[Assert\NotBlank(message: 'Selecione a forma de pagamento.')]
    #[Assert\Choice(choices: ['pix', 'cartao_credito', 'boleto'], message: 'Selecione uma forma de pagamento válida.')]
    public ?string $formaPagamento = null;
}
