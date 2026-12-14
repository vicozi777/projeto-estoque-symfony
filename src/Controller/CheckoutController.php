<?php

namespace App\Controller;

use App\Dto\Checkout;
use App\Entity\Cliente;
use App\Entity\Endereco;
use App\Entity\ItemPedido;
use App\Entity\Pedido;
use App\Entity\Produto;
use App\Entity\Usuario;
use App\Exception\EstoqueInsuficienteException;
use App\Form\CheckoutType;
use App\Repository\ItemPedidoRepository;
use App\Repository\PedidoRepository;
use App\Service\Carrinho;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkout')]
final class CheckoutController extends AbstractController
{
    public function __construct(private readonly Carrinho $carrinho)
    {
    }

    #[Route('', name: 'app_checkout_index', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $resumo = $this->carrinho->resumo($request);

        if ([] === $resumo['itens']) {
            $this->addFlash('warning', 'Seu carrinho está vazio. Adicione produtos antes de finalizar a compra.');

            return $this->redirectToRoute('app_carrinho_index');
        }

        $checkout = new Checkout();
        $usuario = $this->getUser();

        if ($usuario instanceof Usuario) {
            $checkout->nome = (string) $usuario->getNome();
            $checkout->email = (string) $usuario->getEmail();
        }

        $form = $this->createForm(CheckoutType::class, $checkout);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $pedido = $entityManager->wrapInTransaction(
                    fn (): Pedido => $this->criarPedido($checkout, $resumo['itens'], $entityManager)
                );
            } catch (EstoqueInsuficienteException $exception) {
                $this->addFlash('error', $exception->getMessage());

                return $this->redirectToRoute('app_carrinho_index');
            }

            $session = $request->getSession();
            $session->remove('carrinho');
            $session->set('ultimo_pedido_id', $pedido->getId());

            return $this->redirectToRoute('app_checkout_confirmacao');
        }

        return $this->render('checkout/index.html.twig', [
            'form' => $form,
            ...$resumo,
        ]);
    }

    #[Route('/confirmacao', name: 'app_checkout_confirmacao', methods: ['GET'])]
    public function confirmacao(
        Request $request,
        PedidoRepository $pedidos,
        ItemPedidoRepository $itensPedido,
    ): Response {
        $id = $request->getSession()->get('ultimo_pedido_id');

        if (!is_int($id)) {
            return $this->redirectToRoute('app_loja_index');
        }

        $pedido = $pedidos->find($id);

        if (null === $pedido) {
            $request->getSession()->remove('ultimo_pedido_id');

            return $this->redirectToRoute('app_loja_index');
        }

        return $this->render('checkout/confirmacao.html.twig', [
            'pedido' => $pedido,
            'itens' => $itensPedido->findBy(['pedido' => $pedido]),
            'formasPagamento' => Checkout::FORMAS_PAGAMENTO,
        ]);
    }

    /**
     * @param list<array{produto: Produto, quantidade: int, subtotal: float}> $itens
     */
    private function criarPedido(Checkout $checkout, array $itens, EntityManagerInterface $entityManager): Pedido
    {
        $itens = $this->bloquearERevalidarProdutos($itens, $entityManager);

        $cliente = (new Cliente())
            ->setNome((string) $checkout->nome)
            ->setEmail((string) $checkout->email)
            ->setTelefone((string) $checkout->telefone)
            ->setCpf((string) $checkout->cpf)
            ->setCriadoEm(new \DateTime());

        $entityManager->persist($cliente);

        $endereco = (new Endereco())
            ->setCep((string) $checkout->cep)
            ->setLogradouro((string) $checkout->logradouro)
            ->setNumero((string) $checkout->numero)
            ->setComplemento($checkout->complemento)
            ->setBairro((string) $checkout->bairro)
            ->setCidade((string) $checkout->cidade)
            ->setUf(strtoupper((string) $checkout->uf))
            ->setCliente($cliente);

        $entityManager->persist($endereco);

        $total = 0.0;

        foreach ($itens as $item) {
            $total += $item['subtotal'];
        }

        $pedido = (new Pedido())
            ->setCliente($cliente)
            ->setEndereco($endereco)
            ->setFormaPagamento((string) $checkout->formaPagamento)
            ->setValorTotal(number_format($total, 2, '.', ''))
            ->setCriadoEm(new \DateTime());

        $entityManager->persist($pedido);

        foreach ($itens as $item) {
            $itemPedido = (new ItemPedido())
                ->setPedido($pedido)
                ->setProduto($item['produto'])
                ->setQuantidade($item['quantidade'])
                ->setValorUnitario(number_format((float) $item['produto']->getPreco(), 2, '.', ''));

            $entityManager->persist($itemPedido);

            $item['produto']->setQuantidade($item['produto']->getQuantidade() - $item['quantidade']);
        }

        return $pedido;
    }

    /**
     * @param list<array{produto: Produto, quantidade: int, subtotal: float}> $itens
     *
     * @return list<array{produto: Produto, quantidade: int, subtotal: float}>
     */
    private function bloquearERevalidarProdutos(array $itens, EntityManagerInterface $entityManager): array
    {
        $revalidados = [];

        foreach ($itens as $item) {
            $produto = $item['produto'];

            $entityManager->lock($produto, LockMode::PESSIMISTIC_WRITE);
            $entityManager->refresh($produto);

            if (!$produto->isAtivo()) {
                throw new EstoqueInsuficienteException(sprintf(
                    'O produto "%s" não está mais disponível.',
                    (string) $produto->getNome()
                ));
            }

            if ($item['quantidade'] > $produto->getQuantidade()) {
                throw new EstoqueInsuficienteException(sprintf(
                    'Não há estoque suficiente para "%s". Ajuste a quantidade no carrinho.',
                    (string) $produto->getNome()
                ));
            }

            $revalidados[] = [
                'produto' => $produto,
                'quantidade' => $item['quantidade'],
                'subtotal' => (float) $produto->getPreco() * $item['quantidade'],
            ];
        }

        return $revalidados;
    }
}
