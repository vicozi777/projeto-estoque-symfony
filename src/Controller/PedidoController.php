<?php

namespace App\Controller;

use App\Dto\Checkout;
use App\Entity\Pedido;
use App\Repository\ItemPedidoRepository;
use App\Repository\PedidoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/app/pedidos')]
final class PedidoController extends AbstractController
{
    #[Route('', name: 'app_pedido_index', methods: ['GET'])]
    public function index(PedidoRepository $pedidos): Response
    {
        return $this->render('pedido/index.html.twig', [
            'pedidos' => $pedidos->findBy([], ['criadoEm' => 'DESC']),
            'formasPagamento' => Checkout::FORMAS_PAGAMENTO,
        ]);
    }

    #[Route('/{id}', name: 'app_pedido_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Pedido $pedido, ItemPedidoRepository $itensPedido): Response
    {
        return $this->render('pedido/show.html.twig', [
            'pedido' => $pedido,
            'itens' => $itensPedido->findBy(['pedido' => $pedido]),
            'formasPagamento' => Checkout::FORMAS_PAGAMENTO,
        ]);
    }
}
