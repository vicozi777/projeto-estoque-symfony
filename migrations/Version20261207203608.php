<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207203608 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cria as tabelas de clientes, endereços, pedidos e itens do pedido.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE cliente (id INT AUTO_INCREMENT NOT NULL, nome VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL, telefone VARCHAR(20) NOT NULL, cpf VARCHAR(14) NOT NULL, criado_em DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE endereco (id INT AUTO_INCREMENT NOT NULL, cep VARCHAR(10) NOT NULL, logradouro VARCHAR(150) NOT NULL, numero VARCHAR(20) NOT NULL, complemento VARCHAR(100) DEFAULT NULL, bairro VARCHAR(100) NOT NULL, cidade VARCHAR(100) NOT NULL, uf VARCHAR(2) NOT NULL, cliente_id INT NOT NULL, PRIMARY KEY (id), INDEX IDX_F8E0D60EDE734E51 (cliente_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE pedido (id INT AUTO_INCREMENT NOT NULL, forma_pagamento VARCHAR(20) NOT NULL, valor_total NUMERIC(10, 2) NOT NULL, criado_em DATETIME NOT NULL, cliente_id INT NOT NULL, endereco_id INT NOT NULL, PRIMARY KEY (id), INDEX IDX_C4EC16CEDE734E51 (cliente_id), INDEX IDX_C4EC16CE1BB76823 (endereco_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE item_pedido (id INT AUTO_INCREMENT NOT NULL, quantidade INT NOT NULL, valor_unitario NUMERIC(10, 2) NOT NULL, pedido_id INT NOT NULL, produto_id INT NOT NULL, PRIMARY KEY (id), INDEX IDX_421563014854653A (pedido_id), INDEX IDX_42156301105CFD56 (produto_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE endereco ADD CONSTRAINT FK_F8E0D60EDE734E51 FOREIGN KEY (cliente_id) REFERENCES cliente (id)');
        $this->addSql('ALTER TABLE pedido ADD CONSTRAINT FK_C4EC16CEDE734E51 FOREIGN KEY (cliente_id) REFERENCES cliente (id)');
        $this->addSql('ALTER TABLE pedido ADD CONSTRAINT FK_C4EC16CE1BB76823 FOREIGN KEY (endereco_id) REFERENCES endereco (id)');
        $this->addSql('ALTER TABLE item_pedido ADD CONSTRAINT FK_421563014854653A FOREIGN KEY (pedido_id) REFERENCES pedido (id)');
        $this->addSql('ALTER TABLE item_pedido ADD CONSTRAINT FK_42156301105CFD56 FOREIGN KEY (produto_id) REFERENCES produto (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE endereco DROP FOREIGN KEY FK_F8E0D60EDE734E51');
        $this->addSql('ALTER TABLE pedido DROP FOREIGN KEY FK_C4EC16CEDE734E51');
        $this->addSql('ALTER TABLE pedido DROP FOREIGN KEY FK_C4EC16CE1BB76823');
        $this->addSql('ALTER TABLE item_pedido DROP FOREIGN KEY FK_421563014854653A');
        $this->addSql('ALTER TABLE item_pedido DROP FOREIGN KEY FK_42156301105CFD56');

        $this->addSql('DROP TABLE item_pedido');
        $this->addSql('DROP TABLE pedido');
        $this->addSql('DROP TABLE endereco');
        $this->addSql('DROP TABLE cliente');
    }
}
