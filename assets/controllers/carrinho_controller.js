import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['conteudo', 'pagina', 'total', 'contador', 'contagemPagina', 'toast', 'painel', 'botao', 'fecharBotao', 'quantidade', 'diminuir', 'aumentar'];

    connect() {
        this.aberto = false;
        this.toastTimeout = null;
        this.atualizarLimitesQuantidade();
    }

    disconnect() {
        document.body.classList.remove('carrinho-sem-scroll');
    }

    abrir() {
        this.aberto = true;
        this.element.classList.add('carrinho-aberto');
        document.body.classList.add('carrinho-sem-scroll');

        if (this.hasPainelTarget) {
            this.painelTarget.setAttribute('aria-hidden', 'false');
        }

        if (this.hasFecharBotaoTarget) {
            this.fecharBotaoTarget.focus();
        }
    }

    fechar() {
        if (!this.aberto) {
            return;
        }

        this.aberto = false;
        this.element.classList.remove('carrinho-aberto');
        document.body.classList.remove('carrinho-sem-scroll');

        if (this.hasPainelTarget) {
            this.painelTarget.setAttribute('aria-hidden', 'true');
        }

        if (this.hasBotaoTarget) {
            this.botaoTarget.focus();
        }
    }

    aumentarQuantidade() {
        this.alterarQuantidade(1);
    }

    diminuirQuantidade() {
        this.alterarQuantidade(-1);
    }

    alterarQuantidade(delta) {
        if (!this.hasQuantidadeTarget) {
            return;
        }

        const input = this.quantidadeTarget;
        const minimo = Number.parseInt(input.min || '1', 10);
        const maximo = Number.parseInt(input.max || '999999', 10);
        const atual = Number.parseInt(input.value || String(minimo), 10);

        input.value = Math.min(maximo, Math.max(minimo, atual + delta));

        this.atualizarLimitesQuantidade();
    }

    atualizarLimitesQuantidade() {
        if (!this.hasQuantidadeTarget) {
            return;
        }

        const input = this.quantidadeTarget;
        const minimo = Number.parseInt(input.min || '1', 10);
        const maximo = Number.parseInt(input.max || '999999', 10);
        const atual = Number.parseInt(input.value || String(minimo), 10);

        if (this.hasDiminuirTarget) {
            this.diminuirTarget.disabled = atual <= minimo;
        }

        if (this.hasAumentarTarget) {
            this.aumentarTarget.disabled = atual >= maximo;
        }
    }

    aumentarItem(event) {
        this.alterarItem(event.currentTarget, 1);
    }

    diminuirItem(event) {
        this.alterarItem(event.currentTarget, -1);
    }

    async alterarItem(botao, delta) {
        const item = botao.closest('[data-carrinho-item]');

        if (!item) {
            return;
        }

        const quantidade = Number.parseInt(item.dataset.carrinhoQuantidade || '1', 10);
        const maximo = Number.parseInt(item.dataset.carrinhoMax || '999999', 10);
        const novaQuantidade = Math.min(maximo, Math.max(1, quantidade + delta));

        if (novaQuantidade === quantidade || !item.dataset.carrinhoUrl) {
            return;
        }

        botao.disabled = true;

        const corpo = new FormData();
        corpo.append('quantidade', String(novaQuantidade));

        try {
            const resposta = await fetch(item.dataset.carrinhoUrl, {
                method: 'POST',
                body: corpo,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
            });
            const dados = await resposta.json();

            if (!resposta.ok || !dados.ok) {
                this.mostrarToast(dados.mensagem || 'Não foi possível atualizar a quantidade.', 'erro');

                return;
            }

            this.atualizar(dados);
            this.animarConteudo();
        } catch (erro) {
            this.mostrarToast('Não foi possível atualizar a quantidade.', 'erro');
        } finally {
            botao.disabled = false;
        }
    }

    async adicionar(event) {
        event.preventDefault();

        const form = event.currentTarget;
        const botao = form.querySelector('button[type="submit"]');

        if (botao) {
            botao.disabled = true;
        }

        try {
            const resposta = await this.enviar(form);
            const dados = await resposta.json();

            if (!resposta.ok || !dados.ok) {
                this.mostrarToast(dados.mensagem || 'Não foi possível adicionar ao carrinho.', 'erro');

                return;
            }

            this.atualizar(dados);
            this.animarAdicao();
            this.mostrarToast(dados.mensagem || 'Produto adicionado ao carrinho!', 'sucesso');
        } catch (erro) {
            this.mostrarToast('Não foi possível adicionar ao carrinho.', 'erro');
        } finally {
            if (botao) {
                botao.disabled = false;
            }
        }
    }

    async remover(event) {
        event.preventDefault();

        const form = event.currentTarget;

        try {
            const resposta = await this.enviar(form);
            const dados = await resposta.json();

            if (!resposta.ok || !dados.ok) {
                this.mostrarToast(dados.mensagem || 'Não foi possível remover o produto.', 'erro');

                return;
            }

            this.atualizar(dados);
            this.animarConteudo();
            this.mostrarToast(dados.mensagem || 'Produto removido do carrinho.', 'sucesso');
        } catch (erro) {
            this.mostrarToast('Não foi possível remover o produto.', 'erro');
        }
    }

    enviar(form) {
        return fetch(form.action, {
            method: form.method || 'POST',
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json',
            },
        });
    }

    atualizar(dados) {
        if (this.hasConteudoTarget) {
            this.conteudoTarget.innerHTML = dados.html;
        }

        if (this.hasPaginaTarget && dados.htmlPagina) {
            this.paginaTarget.innerHTML = dados.htmlPagina;
        }

        if (this.hasTotalTarget) {
            this.totalTarget.textContent = dados.totalFormatado;
        }

        if (this.hasContadorTarget) {
            this.contadorTarget.textContent = dados.quantidade;
            this.contadorTarget.hidden = 0 === dados.quantidade;
        }

        if (this.hasContagemPaginaTarget) {
            const singular = this.contagemPaginaTarget.dataset.singular || 'item';
            const plural = this.contagemPaginaTarget.dataset.plural || 'itens';
            const rotulo = 1 === dados.quantidade ? singular : plural;

            this.contagemPaginaTarget.textContent = `${dados.quantidade} ${rotulo}`;
        }
    }

    animarAdicao() {
        if (this.hasBotaoTarget) {
            this.botaoTarget.classList.remove('carrinho-fixo--adicionado');
            void this.botaoTarget.offsetWidth;
            this.botaoTarget.classList.add('carrinho-fixo--adicionado');
        }

        this.animarConteudo();
    }

    animarConteudo() {
        if (this.hasConteudoTarget) {
            this.conteudoTarget.classList.remove('carrinho-lateral-conteudo--atualizado');
            void this.conteudoTarget.offsetWidth;
            this.conteudoTarget.classList.add('carrinho-lateral-conteudo--atualizado');
        }

        if (this.hasPaginaTarget) {
            this.paginaTarget.classList.remove('carrinho-pagina--atualizada');
            void this.paginaTarget.offsetWidth;
            this.paginaTarget.classList.add('carrinho-pagina--atualizada');
        }
    }

    mostrarToast(mensagem, tipo) {
        if (!this.hasToastTarget) {
            return;
        }

        this.toastTarget.textContent = mensagem;
        this.toastTarget.classList.remove('carrinho-toast--sucesso', 'carrinho-toast--erro');
        this.toastTarget.classList.add('carrinho-toast--' + tipo, 'carrinho-toast--visivel');

        clearTimeout(this.toastTimeout);
        this.toastTimeout = setTimeout(() => {
            this.toastTarget.classList.remove('carrinho-toast--visivel');
        }, 2500);
    }
}
