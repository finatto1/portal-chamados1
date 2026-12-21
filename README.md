# Portal de Chamados de TI

Sistema web para abertura e acompanhamento de chamados de suporte de TI, com área separada para quem abre o chamado (servidor) e para a equipe de TI. Desenvolvido em **Laravel 13** e **PHP 8.3**.

> Existe também uma [versão em TypeScript](https://github.com/finatto1/portal-chamados-ts) da mesma aplicação (Express, Kysely, Zod), que usa o mesmo banco de dados.

![Painel da TI](https://github.com/finatto1/portal-chamados-ts/raw/main/prints/06-painel-ti-indicadores.jpg)

## Funcionalidades

**Área do servidor**
- Abertura de chamados com tipo, local, descrição, urgência e fotos anexadas
- Número de protocolo para cada chamado, com consulta pelo protocolo
- Lista "Meus chamados" para acompanhar o status de cada atendimento
- Base de conhecimento com artigos de ajuda, sugestões e avaliação

**Área da TI**
- Painel com indicadores, gráficos e chamados por urgência
- Prazo de atendimento calculado pela urgência, com aviso de chamados atrasados
- Atribuição de técnico responsável, mudança de status e histórico de cada alteração
- Respostas prontas para agilizar o atendimento
- Inventário de equipamentos, com vínculo ao chamado (equipamentos são desativados, não excluídos, para manter o histórico)
- Cadastro de artigos da base de conhecimento
- Relatório de chamados e exportação em CSV

**Segurança**
- Autenticação com Laravel Breeze
- Controle de acesso por perfil (`servidor` e `ti`) com middleware próprio
- Anexos acessíveis apenas pelo dono do chamado e pela TI
- Validação de uploads (somente imagens, quantidade limitada)

## Telas

| Novo chamado | Detalhe do chamado (TI) |
| --- | --- |
| ![Novo chamado](https://github.com/finatto1/portal-chamados-ts/raw/main/prints/03-novo-chamado.jpg) | ![Detalhe do chamado](https://github.com/finatto1/portal-chamados-ts/raw/main/prints/10-detalhe-chamado-ti.jpg) |

| Gráfico por dia | Relatório |
| --- | --- |
| ![Gráfico por dia](https://github.com/finatto1/portal-chamados-ts/raw/main/prints/07-painel-ti-grafico-por-dia.jpg) | ![Relatório](https://github.com/finatto1/portal-chamados-ts/raw/main/prints/11-relatorio-pdf.jpg) |

## Tecnologias

- PHP 8.3, Laravel 13, Eloquent, Blade
- Laravel Breeze (autenticação)
- MySQL
- Tailwind CSS e Vite
- PHPUnit (testes de feature)

## Testes

O projeto tem testes de feature para as regras principais: anexos e permissões de acesso, prazos e atrasos por urgência, atribuição de técnico, exportações da TI, base de conhecimento e paginação.

```bash
composer test
```

## Como rodar

```bash
git clone https://github.com/finatto1/portal-chamados1.git
cd portal-chamados1
cp .env.example .env   # ajuste as variáveis DB_*
composer setup         # instala dependências, gera a chave, roda as migrations e o build do front
composer dev           # sobe o servidor de desenvolvimento
```

## Autor

**Guilherme Finatto** · Desenvolvedor Full Stack PHP/Laravel
[LinkedIn](https://www.linkedin.com/in/guilherme-finatto-29509821a) · finatto11@gmail.com
