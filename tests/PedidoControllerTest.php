<?php

namespace App\Tests;

use App\Entity\Usuario;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PedidoControllerTest extends WebTestCase
{
    public function testPaginaDeDetalhesDoPedidoRespondeComOsDadosDoPedido(): void
    {
        $client = static::createClient();
        $manager = static::getContainer()->get('doctrine')->getManager();

        $usuario = $manager->getRepository(Usuario::class)->findOneBy([]);

        if (null === $usuario) {
            self::markTestSkipped('É necessário existir um usuário no banco de testes.');
        }

        $client->loginUser($usuario);

        $pedido = $manager->getRepository(\App\Entity\Pedido::class)->findOneBy([]);

        if (null === $pedido) {
            self::markTestSkipped('É necessário existir um pedido no banco de testes.');
        }

        $crawler = $client->request('GET', '/app/pedidos/'.$pedido->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Pedido #'.$pedido->getId());
        self::assertAnySelectorTextContains('.painel-card h2', 'Dados do cliente');
        self::assertAnySelectorTextContains('.painel-card h2', 'Endereço de entrega');
        self::assertAnySelectorTextContains('.painel-card h2', 'Itens do pedido');
        self::assertSelectorTextContains('body', $pedido->getCliente()->getNome());
        self::assertSelectorTextContains('body', $pedido->getEndereco()->getLogradouro());
    }
}
