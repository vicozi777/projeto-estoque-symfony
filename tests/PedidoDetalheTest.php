<?php

namespace App\Tests;

use App\Entity\Categoria;
use App\Entity\Cliente;
use App\Entity\Endereco;
use App\Entity\ItemPedido;
use App\Entity\Pedido;
use App\Entity\Produto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class PedidoDetalheTest extends KernelTestCase
{
    public function testTelaDeDetalheMostraClienteEnderecoPagamentoEItens(): void
    {
        self::bootKernel();

        $manager = self::getContainer()->get(EntityManagerInterface::class);
        $twig = self::getContainer()->get(Environment::class);

        $cliente = (new Cliente())
            ->setNome('Ana Maria')
            ->setEmail('ana@example.com')
            ->setTelefone('11999999999')
            ->setCpf('123.456.789-00')
            ->setCriadoEm(new \DateTime());

        $endereco = (new Endereco())
            ->setCep('01310-100')
            ->setLogradouro('Avenida Paulista')
            ->setNumero('1000')
            ->setComplemento('Apto 5')
            ->setBairro('Bela Vista')
            ->setCidade('Sao Paulo')
            ->setUf('SP')
            ->setCliente($cliente);

        $categoria = new Categoria();
        $categoria->setNome('Categoria Teste');

        $produto = new Produto();
        $produto->setNome('Produto Teste')
            ->setCodigo('TEST-001')
            ->setCategoria($categoria)
            ->setPreco('10.00')
            ->setQuantidade(5)
            ->setAtivo(true);

        $pedido = (new Pedido())
            ->setCliente($cliente)
            ->setEndereco($endereco)
            ->setFormaPagamento('pix')
            ->setValorTotal('20.00')
            ->setCriadoEm(new \DateTime());

        $item = (new ItemPedido())
            ->setPedido($pedido)
            ->setProduto($produto)
            ->setQuantidade(2)
            ->setValorUnitario('10.00');

        $html = $twig->render('pedido/show.html.twig', [
            'pedido' => $pedido,
            'itens' => [$item],
            'formasPagamento' => ['pix' => 'Pix'],
        ]);

        self::assertStringContainsString('Ana Maria', $html);
        self::assertStringContainsString('ana@example.com', $html);
        self::assertStringContainsString('Avenida Paulista', $html);
        self::assertStringContainsString('Pix', $html);
        self::assertStringContainsString('Produto Teste', $html);
        self::assertStringContainsString('R$ 20,00', $html);

        unset($manager);
    }
}
