# PeçaJá — E-commerce Symfony

Projeto final de e-commerce desenvolvido com Symfony. Possui uma loja pública com
vitrine de produtos, carrinho de compras e checkout completo (dados do cliente,
endereço de entrega e forma de pagamento), além de uma área administrativa
protegida por login para gerenciar categorias e produtos.

## Funcionalidades

### Loja (pública)

- Vitrine com banner de destaque e produtos ativos de todas as categorias
- Menu de categorias fixo ao rolar a página e filtro por categoria
- Card do produto com imagem, preço, categoria e selo de disponibilidade
- Página pública do produto com descrição e estoque disponível
- Carrinho de compras armazenado na sessão:
  - Painel lateral (drawer) com itens, quantidades e total
  - Adicionar, atualizar quantidade e remover itens via AJAX, sem recarregar
  - Contador de itens no botão flutuante do carrinho
  - Fluxo de fallback com recarregamento de página para quem está sem JavaScript
- Validação de estoque ao adicionar e ao alterar quantidades no carrinho
- Checkout com validação dos dados:
  - Nome, e-mail, telefone e CPF
  - Endereço completo (CEP, logradouro, número, complemento, bairro, cidade e UF)
  - Forma de pagamento (Pix, cartão de crédito ou boleto)
- Página de confirmação do pedido com resumo do cliente, entrega, pagamento e itens
- Baixa automática do estoque ao finalizar a compra, com revalidação e bloqueio
  pessimista dos produtos para evitar venda acima do estoque

### Administração (requer login)

- Login e logout de usuários
- CRUD de categorias (listar, cadastrar, ver, editar e excluir)
  - Categorias com produtos não podem ser excluídas
- CRUD de produtos (listar, cadastrar, ver, editar e excluir)
  - Nome, código/SKU, categoria, descrição, imagem (URL), preço,
    quantidade em estoque, estoque mínimo e status ativo/inativo
- Indicador visual de estoque baixo e de produto esgotado

## Tecnologias

- PHP 8.4
- Symfony 8.1
- Doctrine ORM 3 e Doctrine Migrations
- Twig
- AssetMapper, Stimulus e Turbo
- PostgreSQL ou MySQL
- PHPUnit

## Requisitos

- PHP 8.4 ou superior com as extensões exigidas pelo Symfony
- Composer
- Um banco de dados PostgreSQL ou MySQL em execução (ou Docker)

## Instalação

```bash
git clone <URL_DO_REPOSITORIO> projeto-estoque-symfony
cd projeto-estoque-symfony
composer install
```

Configure a conexão com o banco em `.env.local` (recomendado, pois não vai para o
Git):

```dotenv
DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5432/app?serverVersion=16&charset=utf8"
# ou
DATABASE_URL="mysql://usuario:senha@127.0.0.1:3306/projeto-estoque-symfony?serverVersion=8.0.32&charset=utf8"
```

Se preferir usar o PostgreSQL via Docker, suba o container já configurado no
projeto:

```bash
docker compose up -d
```

Depois crie o banco, rode as migrations e cadastre um usuário para acessar a área
administrativa:

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console app:criar-usuario seu@email.com suaSenha "Seu Nome"
```

Inicie a aplicação:

```bash
symfony serve -d
# ou
php -S localhost:8000 -t public
```

- Loja: http://localhost:8000/ (ou `/loja`)
- Área administrativa: http://localhost:8000/login

## Rotas principais

| Rota                          | Descrição                                        | Acesso   |
| ----------------------------- | ------------------------------------------------ | -------- |
| `/` e `/loja`                 | Vitrine de produtos (com filtro `?categoria=ID`) | Público  |
| `/loja/produto/{id}`          | Página pública do produto                        | Público  |
| `/carrinho`                   | Página do carrinho                               | Público  |
| `/checkout`                   | Formulário de finalização da compra              | Público  |
| `/checkout/confirmacao`       | Confirmação do pedido                            | Público  |
| `/login` e `/logout`          | Autenticação                                     | Público  |
| `/app`                        | Painel inicial da administração                  | Logado   |
| `/categoria`                  | CRUD de categorias                               | Logado   |
| `/produto`                    | CRUD de produtos                                 | Logado   |

## Estrutura do projeto

```
src/
├── Command/       # Comando para criar usuário (app:criar-usuario)
├── Controller/    # Loja, carrinho, checkout, login e CRUDs administrativos
├── Dto/           # DTO de checkout com validações
├── Entity/        # Categoria, Produto, ImagemUrl, Cliente, Endereco, Pedido, ItemPedido e Usuario
├── Form/          # Formulários de produto, categoria e checkout
├── Repository/    # Consultas personalizadas (ex.: vitrine e total por categoria)
└── Service/       # Carrinho (sessão: resumo, adicionar, atualizar e remover)

templates/         # Loja, carrinho, checkout, login e área administrativa
assets/            # CSS e controllers Stimulus (carrinho com AJAX)
migrations/        # Migrations do Doctrine
tests/             # Testes funcionais (Login, Loja, Carrinho/Checkout e Produto)
```

## Testes

```bash
php bin/phpunit
```

Os testes funcionais sobem o kernel e usam um banco de teste separado
(`dbname_suffix` configurado em `config/packages/doctrine.yaml`). Na primeira
execução, crie o banco de teste e rode as migrations nele:

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test
```

## Telas do sistema

> As imagens serão adicionadas posteriormente. Para incluir uma captura de tela,
> substitua o comentário de cada seção pelo código da imagem
> (`<img src="..." alt="..." />` ou o link do GitHub).

### Vitrine / Loja

<!-- COLE AQUI A IMAGEM DA VITRINE (loja) -->

### Página do produto

<!-- COLE AQUI A IMAGEM DA PÁGINA PÚBLICA DO PRODUTO -->

### Carrinho lateral

<!-- COLE AQUI A IMAGEM DO CARRINHO LATERAL (drawer) -->

### Carrinho

<!-- COLE AQUI A IMAGEM DA PÁGINA DO CARRINHO -->

### Checkout

<!-- COLE AQUI A IMAGEM DO FORMULÁRIO DE CHECKOUT -->

### Confirmação do pedido

<!-- COLE AQUI A IMAGEM DA CONFIRMAÇÃO DO PEDIDO -->

### Login

<!-- COLE AQUI A IMAGEM DA TELA DE LOGIN -->

### Categorias (administração)

<!-- COLE AQUI A IMAGEM DA LISTAGEM / CADASTRO DE CATEGORIAS -->

### Produtos (administração)

<!-- COLE AQUI A IMAGEM DA LISTAGEM / CADASTRO DE PRODUTOS -->

## Observações

- O carrinho é mantido na sessão; não há login obrigatório para comprar.
- As imagens dos produtos são cadastradas por URL, não há upload de arquivos.
- O pagamento é apenas registrado como forma escolhida; não há integração com
  gateway de pagamento real.

## Autor

MSCODE — Arthur S. Viçozi e Miguel S. Freitas 
