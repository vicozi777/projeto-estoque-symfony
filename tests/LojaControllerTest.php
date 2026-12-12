<?php

namespace App\Tests;

use App\Entity\Categoria;
use App\Entity\Cliente;
use App\Entity\Endereco;
use App\Entity\ItemPedido;
use App\Entity\Pedido;
use App\Entity\Produto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LojaControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $this->em->getConnection()->executeStatement('DELETE FROM item_pedido');
        $this->em->getConnection()->executeStatement('DELETE FROM pedido');
        $this->em->getConnection()->executeStatement('DELETE FROM endereco');
        $this->em->getConnection()->executeStatement('DELETE FROM cliente');
        $this->em->getConnection()->executeStatement('DELETE FROM imagem_url');
        $this->em->getConnection()->executeStatement('DELETE FROM produto');
        $this->em->getConnection()->executeStatement('DELETE FROM categoria');
    }

    public function testVitrineMostraApenasProdutosAtivos(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $this->criarProduto('iPhone 16', 'IPH16', $categoria);
        $this->criarProduto('iPhone 15', 'IPH15', $categoria, false);

        $this->client->request('GET', '/loja');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Todos os produtos');
        self::assertSelectorTextContains('.loja-vitrine', 'iPhone 16');
        self::assertSelectorTextNotContains('.loja-vitrine', 'iPhone 15');
        self::assertSelectorTextContains('.loja-menu', 'Celulares');
    }

    public function testVitrineMostraBannerDeDestaque(): void
    {
        $this->client->request('GET', '/loja');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('section.loja-banner img[src="/images/banner-loja.jpg"]');
        self::assertSelectorTextContains('.loja-banner-texto', 'Ofertas da semana');
        self::assertSelectorExists('.loja-banner-cta[href="#loja-produtos"]');
        self::assertSelectorExists('main#loja-produtos');
    }

    public function testMenuDeCategoriasFicaFixoAoRolar(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $this->criarProduto('iPhone 16', 'IPH16', $categoria);

        $this->client->request('GET', '/loja');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('nav.loja-menu');

        $css = (string) file_get_contents(\dirname(__DIR__).'/assets/styles/app.css');

        self::assertMatchesRegularExpression(
            '/\.loja-menu\s*\{[^}]*position:\s*sticky;[^}]*top:\s*0;/s',
            $css,
            'O menu de categorias deve ficar fixo no topo ao rolar a página.'
        );
    }

    public function testRaizMostraLoja(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $this->criarProduto('iPhone 16', 'IPH16', $categoria);

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Todos os produtos');
        self::assertSelectorTextContains('.loja-vitrine', 'iPhone 16');
    }

    public function testFiltroPorCategoria(): void
    {
        $celulares = $this->criarCategoria('Celulares');
        $moveis = $this->criarCategoria('Móveis');
        $this->criarProduto('iPhone 16', 'IPH16', $celulares);
        $this->criarProduto('Sofá Cama', 'SOFA1', $moveis);

        $this->client->request('GET', '/loja?categoria='.$moveis->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Móveis');
        self::assertSelectorTextContains('.loja-vitrine', 'Sofá Cama');
        self::assertSelectorTextNotContains('.loja-vitrine', 'iPhone 16');
    }

    public function testCardMostraImagemDoProduto(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria);
        $produto->setImagemUrl('https://example.com/iphone.jpg');
        $this->em->flush();

        $this->client->request('GET', '/loja?categoria='.$categoria->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.produto-card img[src="https://example.com/iphone.jpg"]');
        self::assertSelectorExists('.produto-card img[alt="iPhone 16"]');
    }

    public function testCardSemImagemMostraPlaceholder(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $this->criarProduto('iPhone 16', 'IPH16', $categoria);

        $this->client->request('GET', '/loja?categoria='.$categoria->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.produto-card .imagem-placeholder');
        self::assertSelectorNotExists('.produto-card img');
    }

    public function testCategoriaInexistenteRetorna404(): void
    {
        $this->client->request('GET', '/loja?categoria=999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testCardInteiroLevaAPaginaPublicaDoProduto(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $crawler = $this->client->request('GET', '/loja');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a.produto-card-link[href="/loja/produto/'.$produto->getId().'"]');
        self::assertSelectorNotExists('.produto-card .produto-botao');
        self::assertSelectorTextNotContains('.produto-card', 'Ver produto');
        self::assertSelectorExists('button.carrinho-fixo');
        self::assertSelectorExists('.carrinho-lateral a[href="/carrinho"]');

        $this->client->click($crawler->filter('a.produto-card-link')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'iPhone 16');
        self::assertSelectorExists('button.carrinho-fixo');
        self::assertSelectorExists(
            'form[action="/carrinho/adicionar/'.$produto->getId().'"]'
            .'[data-action="submit->carrinho#adicionar"] button.produto-botao'
        );
        self::assertSelectorExists('input[name="quantidade"][data-carrinho-target="quantidade"]');
        self::assertSelectorExists('button[data-action="carrinho#diminuirQuantidade"]');
        self::assertSelectorExists('button[data-action="carrinho#aumentarQuantidade"]');
    }

    public function testProdutoInativoNaoTemPaginaPublica(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 15', 'IPH15', $categoria, false, 5);

        $this->client->request('GET', '/loja/produto/'.$produto->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testCarrinhoEAbertoSemLogin(): void
    {
        $this->client->request('GET', '/carrinho');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Meu carrinho');
    }

    public function testAdicionarAoCarrinhoSemLogin(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 2,
        ]);

        self::assertResponseRedirects('/carrinho');

        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.carrinho-itens-lista', 'iPhone 16');
        self::assertSelectorTextContains('.carrinho-resumo-linha--total', 'R$ 200,00');
    }

    public function testAdicionarAoCarrinhoViaAjaxRetornaResumoJson(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 2,
        ], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseIsSuccessful();

        $dados = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertTrue($dados['ok']);
        self::assertSame(2, $dados['quantidade']);
        self::assertSame('R$ 200,00', $dados['totalFormatado']);
        self::assertStringContainsString('iPhone 16', $dados['html']);
    }

    public function testAdicionarAoCarrinhoViaAjaxSemEstoqueRetornaErro(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 2);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 99,
        ], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseStatusCodeSame(422);

        $dados = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertFalse($dados['ok']);
        self::assertSame('Quantidade maior que o estoque disponível.', $dados['mensagem']);
    }

    public function testResumoDoCarrinhoRetornaJson(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 1,
        ]);

        $this->client->request('GET', '/carrinho/resumo', [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        self::assertResponseIsSuccessful();

        $dados = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertTrue($dados['ok']);
        self::assertSame(1, $dados['quantidade']);
        self::assertStringContainsString('iPhone 16', $dados['html']);
    }

    public function testPaginaDoCarrinhoTemControlesDeQuantidadeERemover(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 1,
        ]);

        $this->client->request('GET', '/carrinho');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-carrinho-item][data-carrinho-quantidade="1"]');
        self::assertSelectorExists('button[data-action="carrinho#aumentarItem"]');
        self::assertSelectorExists('button[data-action="carrinho#diminuirItem"]');
        self::assertSelectorExists(
            'form[action="/carrinho/remover/'.$produto->getId().'"]'
            .'[data-action="submit->carrinho#remover"]'
        );
    }

    public function testAtualizarQuantidadeViaAjax(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 1,
        ]);

        $this->client->request('POST', '/carrinho/atualizar/'.$produto->getId(), [
            'quantidade' => 3,
        ], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseIsSuccessful();

        $dados = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertTrue($dados['ok']);
        self::assertSame(3, $dados['quantidade']);
        self::assertSame('R$ 300,00', $dados['totalFormatado']);
        self::assertStringContainsString('iPhone 16', $dados['htmlPagina']);

        $this->client->request('GET', '/carrinho');

        self::assertSelectorExists('[data-carrinho-quantidade="3"]');
    }

    public function testAtualizarQuantidadeSemJavascriptRedireciona(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 1,
        ]);

        $this->client->request('POST', '/carrinho/atualizar/'.$produto->getId(), [
            'quantidade' => 2,
        ]);

        self::assertResponseRedirects('/carrinho');

        $this->client->followRedirect();

        self::assertSelectorExists('[data-carrinho-quantidade="2"]');
    }

    public function testNaoPermiteUltrapassarEstoqueAoAtualizarQuantidade(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 2);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 1,
        ]);

        $this->client->request('POST', '/carrinho/atualizar/'.$produto->getId(), [
            'quantidade' => 3,
        ], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseStatusCodeSame(422);

        $dados = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertFalse($dados['ok']);
        self::assertSame('Não há estoque suficiente para essa quantidade.', $dados['mensagem']);

        $this->client->request('GET', '/carrinho');

        self::assertSelectorExists('[data-carrinho-quantidade="1"]');
    }

    public function testDiminuirQuantidadeMantemMinimoDeUm(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 3,
        ]);

        $this->client->request('POST', '/carrinho/atualizar/'.$produto->getId(), [
            'quantidade' => 1,
        ], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/carrinho');

        self::assertSelectorExists('[data-carrinho-quantidade="1"]');
    }

    public function testAtualizarQuantidadeParaZeroRemoveItem(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 2,
        ]);

        $this->client->request('POST', '/carrinho/atualizar/'.$produto->getId(), [
            'quantidade' => 0,
        ], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseIsSuccessful();

        $dados = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertSame(0, $dados['quantidade']);
        self::assertStringContainsString('Seu carrinho está vazio', $dados['htmlPagina']);
    }

    public function testCheckoutExigeCarrinhoComItens(): void
    {
        $this->client->request('GET', '/checkout');

        self::assertResponseRedirects('/carrinho');
    }

    public function testCheckoutExibeFormularioEResumoDoPedido(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 2,
        ]);

        $this->client->request('GET', '/checkout');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Finalizar compra');
        self::assertSelectorExists('form[name="checkout"]');
        self::assertSelectorExists('input[name="checkout[nome]"]');
        self::assertSelectorExists('input[name="checkout[email]"]');
        self::assertSelectorExists('input[name="checkout[cep]"]');
        self::assertSelectorExists('input[name="checkout[formaPagamento]"][value="pix"]');
        self::assertSelectorTextContains('.checkout-resumo', 'iPhone 16');
        self::assertSelectorTextContains('.checkout-resumo', 'R$ 200,00');
    }

    public function testCheckoutCriaPedidoERedirecionaParaConfirmacao(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 2,
        ]);

        $crawler = $this->client->request('GET', '/checkout');
        $form = $crawler->selectButton('Finalizar pedido')->form($this->dadosCheckout());

        $this->client->submit($form);

        self::assertResponseRedirects('/checkout/confirmacao');

        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Pedido confirmado!');
        self::assertSelectorTextContains('.checkout-confirmacao', 'Maria Silva');
        self::assertSelectorTextContains('.checkout-confirmacao', 'iPhone 16');
        self::assertSelectorTextContains('.checkout-confirmacao', 'Pix');
        self::assertSelectorTextContains('.checkout-confirmacao-total', 'R$ 200,00');

        $this->em->clear();

        $pedido = $this->em->getRepository(Pedido::class)->findOneBy([]);
        self::assertNotNull($pedido);
        self::assertSame('pix', $pedido->getFormaPagamento());
        self::assertSame('200.00', $pedido->getValorTotal());
        self::assertSame(3, $this->em->getRepository(Produto::class)->find($produto->getId())->getQuantidade());

        $cliente = $pedido->getCliente();
        self::assertInstanceOf(Cliente::class, $cliente);
        self::assertSame('Maria Silva', $cliente->getNome());
        self::assertSame('maria@example.com', $cliente->getEmail());
        self::assertSame('(11) 99999-9999', $cliente->getTelefone());
        self::assertSame('123.456.789-00', $cliente->getCpf());
        self::assertCount(1, $this->em->getRepository(Cliente::class)->findAll());

        $endereco = $pedido->getEndereco();
        self::assertInstanceOf(Endereco::class, $endereco);
        self::assertSame('01001-000', $endereco->getCep());
        self::assertSame('Praça da Sé', $endereco->getLogradouro());
        self::assertSame('100', $endereco->getNumero());
        self::assertSame('Apto 12', $endereco->getComplemento());
        self::assertSame('Centro', $endereco->getBairro());
        self::assertSame('São Paulo', $endereco->getCidade());
        self::assertSame('SP', $endereco->getUf());
        self::assertSame($cliente, $endereco->getCliente());
        self::assertCount(1, $this->em->getRepository(Endereco::class)->findAll());

        $itens = $this->em->getRepository(ItemPedido::class)->findBy(['pedido' => $pedido]);
        self::assertCount(1, $itens);
        self::assertSame(2, $itens[0]->getQuantidade());
        self::assertSame('100.00', $itens[0]->getValorUnitario());

        $this->client->request('GET', '/carrinho');

        self::assertSelectorTextContains('.carrinho-vazio', 'Seu carrinho está vazio');
    }

    public function testCheckoutBaixaEstoqueDeTodosOsItens(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $primeiro = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);
        $segundo = $this->criarProduto('iPhone 15', 'IPH15', $categoria, true, 4);

        $this->client->request('POST', '/carrinho/adicionar/'.$primeiro->getId(), [
            'quantidade' => 2,
        ]);
        $this->client->request('POST', '/carrinho/adicionar/'.$segundo->getId(), [
            'quantidade' => 3,
        ]);

        $crawler = $this->client->request('GET', '/checkout');
        $form = $crawler->selectButton('Finalizar pedido')->form($this->dadosCheckout());

        $this->client->submit($form);

        self::assertResponseRedirects('/checkout/confirmacao');

        $this->em->clear();

        $pedido = $this->em->getRepository(Pedido::class)->findOneBy([]);
        self::assertNotNull($pedido);
        self::assertSame('500.00', $pedido->getValorTotal());

        self::assertSame(3, $this->em->getRepository(Produto::class)->find($primeiro->getId())->getQuantidade());
        self::assertSame(1, $this->em->getRepository(Produto::class)->find($segundo->getId())->getQuantidade());

        $itens = $this->em->getRepository(ItemPedido::class)->findBy(['pedido' => $pedido]);
        self::assertCount(2, $itens);

        $this->client->request('GET', '/carrinho');

        self::assertSelectorTextContains('.carrinho-vazio', 'Seu carrinho está vazio');
    }

    public function testCheckoutNaoCriaPedidoComDadosInvalidos(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 1,
        ]);

        $crawler = $this->client->request('GET', '/checkout');
        $form = $crawler->selectButton('Finalizar pedido')->form();

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.checkout-form-card', 'Informe seu nome.');
        self::assertSelectorTextContains('.checkout-form-card', 'Selecione a forma de pagamento.');
        self::assertCount(0, $this->em->getRepository(Pedido::class)->findAll());
    }

    public function testCheckoutBloqueiaPedidoSemEstoqueSuficiente(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('POST', '/carrinho/adicionar/'.$produto->getId(), [
            'quantidade' => 2,
        ]);

        $produto->setQuantidade(1);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/checkout');
        $form = $crawler->selectButton('Finalizar pedido')->form($this->dadosCheckout());

        $this->client->submit($form);

        self::assertResponseRedirects('/carrinho');

        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-error', 'Não há estoque suficiente');
        self::assertCount(0, $this->em->getRepository(Pedido::class)->findAll());
    }

    public function testPaginaAdministrativaDeProdutoContinuaProtegida(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = $this->criarProduto('iPhone 16', 'IPH16', $categoria, true, 5);

        $this->client->request('GET', '/produto/'.$produto->getId());

        self::assertResponseRedirects('/login');
    }

    /**
     * @return array<string, string>
     */
    private function dadosCheckout(): array
    {
        return [
            'checkout[nome]' => 'Maria Silva',
            'checkout[email]' => 'maria@example.com',
            'checkout[telefone]' => '(11) 99999-9999',
            'checkout[cpf]' => '123.456.789-00',
            'checkout[cep]' => '01001-000',
            'checkout[logradouro]' => 'Praça da Sé',
            'checkout[numero]' => '100',
            'checkout[complemento]' => 'Apto 12',
            'checkout[bairro]' => 'Centro',
            'checkout[cidade]' => 'São Paulo',
            'checkout[uf]' => 'SP',
            'checkout[formaPagamento]' => 'pix',
        ];
    }

    private function criarCategoria(string $nome): Categoria
    {
        $categoria = (new Categoria())->setNome($nome);
        $this->em->persist($categoria);
        $this->em->flush();

        return $categoria;
    }

    private function criarProduto(
        string $nome,
        string $codigo,
        Categoria $categoria,
        bool $ativo = true,
        int $quantidade = 0,
    ): Produto {
        $produto = (new Produto())
            ->setNome($nome)
            ->setCodigo($codigo)
            ->setPreco('100.00')
            ->setCategoria($categoria)
            ->setAtivo($ativo)
            ->setQuantidade($quantidade);

        $this->em->persist($produto);
        $this->em->flush();

        return $produto;
    }
}
