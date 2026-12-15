<?php

namespace App\Tests;

use App\Entity\Usuario;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PainelTest extends WebTestCase
{
    public function testInicioNaoMostraResumoDePedidosCategoriasEProdutos(): void
    {
        $client = static::createClient();
        $manager = static::getContainer()->get('doctrine')->getManager();

        $usuario = $manager->getRepository(Usuario::class)->findOneBy([]);

        if (null === $usuario) {
            self::markTestSkipped('É necessário existir um usuário no banco de testes.');
        }

        $client->loginUser($usuario);
        $client->request('GET', '/app');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.loja-logo');
        self::assertSelectorNotExists('.painel-stat');
        self::assertSelectorNotExists('.painel-tabela');
        self::assertSelectorTextNotContains('body', 'Painel de controle');
        self::assertSelectorTextNotContains('body', 'Painel administrativo');
        self::assertSelectorTextNotContains('.painel-conteudo', 'Pedidos');
        self::assertSelectorTextNotContains('.painel-conteudo', 'Categorias');
        self::assertSelectorTextNotContains('.painel-conteudo', 'Produtos');
    }
}
