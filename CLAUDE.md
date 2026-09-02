<!-- <laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>2 -->
# Contexto do Projeto MobGestor - Instruções para Claude Code

Este documento resume tudo que foi decidido e feito no projeto MobGestor até agora, numa conversa anterior com o Claude no navegador. O objetivo é você (Claude Code) continuar o desenvolvimento a partir daqui, sem repetir decisões já tomadas nem os erros que já foram resolvidos. Leia o documento inteiro antes de rodar qualquer comando.

## 1. Sobre o projeto

MobGestor é um sistema web de gestão para micro e pequenas marcenarias (móveis planejados), desenvolvido como TCC. Objetivo: controlar materiais em estoque, clientes, projetos, funcionários e cálculo de custos/orçamento.

## 2. Preferências de comunicação do usuário

O usuário pediu explicitamente que qualquer IA que trabalhe com ele siga isto:

- Nunca usar travessão (—)
- Não abrir respostas com "Ótima pergunta" ou enrolação
- Direto ao ponto primeiro, explicação depois
- Não inventar número, dado ou versão, se não tiver certeza, diz isso claramente
- Não concordar com tudo, corrige o usuário quando ele estiver errado
- Não abusar de negrito, bullet e título quando duas frases resolvem
- Não usar emoji
- Nos commits Git: a mensagem é só a mensagem. Nunca adicionar "Co-Authored-By" ou qualquer trailer mencionando IA. A IA não aparece como autor, coautor ou committer em nenhum commit.
- Fazer um commit a cada requisito (RF ou RNF) implementado e testado, não acumular vários requisitos num commit só. Mensagem no formato `tipo: RFxx descrição curta` (tipo pode ser `feat`, `fix`, `test`, `docs`), tudo em português. Exemplo: `feat: RF01 cadastro de chapas (model, migration, controller)`.
- Comentários de código sempre em português, nunca em inglês. Nomes de variáveis, métodos customizados, tabelas e colunas também em português sempre que possível. Exceção: nomes exigidos pela convenção do próprio Laravel (métodos de resource controller como `index`, `store`, `update`, `destroy`, `edit`, `create`, `show`, e nomes de propriedades do Eloquent) continuam em inglês, porque fazem parte do contrato do framework, mudar isso quebraria as rotas resource e outras convenções automáticas. Fora esses casos pontuais, tudo em português.
- Código limpo: comentário só quando agrega algo que o nome da variável/método já não deixa claro. Preferir nomes autoexplicativos em português a comentário explicando o óbvio.

## 3. Stack tecnológico definido (não mudar sem avisar o usuário)

- Backend: Laravel 13.30.0 (PHP), padrão MVC
- Frontend: Blade + Bootstrap 5.3.8 (via `laravel/ui`, não Tailwind)
- Banco de dados: PostgreSQL (decisão final do usuário, o documento original de requisitos cita MySQL por engano, ver seção 7)
- Build de assets: Vite 5.x + laravel-vite-plugin 1.x (ver motivo na seção 5, não atualizar pra versões mais novas sem testar)
- Ambiente: Docker Desktop + WSL2 (Ubuntu) + Laravel Sail
- Controle de versão: Git, repositório no GitHub

## 4. Ambiente de desenvolvimento

O projeto roda inteiro em containers Docker via Sail, dentro do WSL2 no Windows. Não existe PHP, Composer nem PostgreSQL instalado nativamente no Windows sendo usado, tudo passa pelos containers.

Comandos do dia a dia (rodar sempre dentro do terminal WSL2, na pasta do projeto):

```
./vendor/bin/sail up -d          # sobe os containers
./vendor/bin/sail down            # derruba os containers
./vendor/bin/sail artisan ...     # qualquer comando artisan
./vendor/bin/sail composer ...    # qualquer comando composer
./vendor/bin/sail npm ...         # qualquer comando npm
```

Dados de conexão do banco (já configurados no `.env`, não precisa mexer):

```
DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=mobgestor
DB_USERNAME=sail
DB_PASSWORD=password
```

## 5. Armadilhas já resolvidas (não repetir o diagnóstico)

Essas quatro coisas já consumiram bastante tempo de debug numa sessão anterior. Se algum sintoma parecido aparecer de novo, a causa provavelmente é uma dessas:

1. **Vite 8 é incompatível com o laravel-vite-plugin atual.** Foi confirmado via issue oficial do repositório do Vite que a equipe do Laravel ainda estava ajustando o plugin pra funcionar com o Vite 8 na época em que isso foi testado. Resultado prático: build sem erro, mas CSS e JS saem praticamente vazios (poucos bytes). Solução aplicada: fixar `vite@^5` e `laravel-vite-plugin@^1` no `package.json`. Não atualizar pra versões maiores sem testar um build completo antes.

2. **`node_modules` pode corromper no ambiente Windows + WSL2 + Docker.** Em determinado momento, todos os arquivos `.scss` do pacote `bootstrap` dentro de `node_modules` estavam com 0 bytes, mesmo o pacote aparecendo como instalado. Se algo parecido acontecer (build vazio, sem erro), o primeiro passo de diagnóstico é:
```
ls -la node_modules/bootstrap/scss/
```
Se os arquivos estiverem com tamanho 0, a solução é `npm cache clean --force` seguido de `rm -rf node_modules package-lock.json` e `npm install` de novo.

3. **O scaffold do `laravel/ui --auth` gera `resources/js/app.js` praticamente vazio** (só um comentário `//`), sem importar o JavaScript do Bootstrap. Isso faz dropdowns, modais e outros componentes JS do Bootstrap não funcionarem (por exemplo, o menu de logout não abre). O conteúdo correto de `resources/js/app.js` é:
```js
import './bootstrap';
import * as bootstrap from 'bootstrap';
```

4. **O pacote `axios`, usado pelo `resources/js/bootstrap.js` padrão do Laravel, não vem instalado por padrão** no scaffold gerado via `laravel.build`. Se o build falhar com "Rollup failed to resolve import axios", rodar `npm install axios --save-dev`.

## 5A. Protótipo visual e layout base

O usuário desenhou um protótipo completo de 9 telas (Dashboard, Clientes, Novo Projeto em 2 etapas, Materiais do Projeto, Produção/Checklist, Custos do Projeto, Estoque, Relatórios). As imagens estão em `docs/prototipo/` dentro do repositório (o usuário foi instruído a salvar lá). Antes de construir qualquer view, abra e observe essas imagens diretamente, não construa a interface só a partir da descrição abaixo.

Resumo do padrão visual observado, pra referência rápida:
- Sidebar fixa à esquerda, fundo escuro (quase preto/azul marinho), com os itens: Dashboard, Projetos, Orçamentos, Clientes, Materiais, Estoque, Funcionários, Produção/Checklist, Relatórios, Configurações
- Barra superior clara, com campo de busca ("Buscar no sistema... Ctrl+K"), sino de notificações com badge numérico, avatar do usuário com nome e perfil (ex. "Fernando, Administrador")
- Cards de indicador no topo de cada página (ícone colorido, número grande, label, variação percentual em relação ao período anterior)
- Tabelas com busca, filtros em dropdown, paginação, coluna de ações com ícones de editar/excluir
- Formulários multi-etapa com indicador de progresso numerado (visto no fluxo de "Novo Projeto")
O `laravel/ui` atual gera um layout com barra clara no topo, sem sidebar. Isso não bate com o protótipo. É necessário construir um layout Blade novo (substituindo ou complementando `resources/views/layouts/app.blade.php`) antes de construir as views dos módulos de negócio.

## 5B. Ordem de trabalho definida

Não seguir "todo o backend primeiro, todo o frontend depois". Cada sprint deve entregar algo utilizável de ponta a ponta. A ordem combinada é:

1. Construir o layout base (sidebar + topo) reproduzindo o protótipo, uma única vez, reutilizado por todas as telas seguintes
2. Para cada módulo, dentro de cada sprint: back-end primeiro (migration, model, controller, rotas), validado antes de seguir, depois a view daquele módulo já usando o layout novo

## 5C. Estrutura de dados de Materiais (Sprint 1)

Decisão tomada com base no protótipo real (telas de Estoque e Materiais do Projeto): tabela única `materiais`, não uma tabela por tipo. O protótipo já mostra os RF01 a RF10 agrupados por uma coluna de categoria, não em módulos separados.

Categorias definidas (campo `categoria`, string ou enum):
- Chapas (RF01)
- Ferragens (RF02 corrediças, RF03 dobradiças, RF04 suportes)
- Parafusos (RF05)
- Fita de Borda (RF06)
- Acabamentos (RF07 colas)
- Puxadores (RF08, categoria própria)
- LEDs (RF09, categoria própria)
- Perfis para Portas (RF10, categoria própria)

Campos da tabela `materiais`, com base nas colunas visíveis no protótipo:
- `nome` (string)
- `categoria` (string, uma das oito acima)
- `especificacao` (string, texto livre, ex. "2750x1850", "22mm", "3,5x16mm", não campos estruturados separados)
- `unidade` (string, ex. un, m, par)
- `estoque_atual` (integer ou decimal, dependendo da unidade)
- `estoque_minimo` (integer ou decimal)
- `custo_unitario` (decimal)
- `localizacao` (string, ex. "Depósito A", campo visto no protótipo, não estava no RF original)

O RF10 não especifica campos exatos pra "perfis para portas", os campos acima (padrão) foram assumidos, confirmar com o usuário se aparecer necessidade de campo extra.

## 5D. Requisitos adicionados após o levantamento inicial

O usuário decidiu incluir um dashboard com indicadores e gráficos (visto no protótipo, tela 01 e tela 09), que não estava nos RF01-RF41 originais. Isso foi formalizado como dois novos requisitos, que precisam ser adicionados ao documento de requisitos do TCC (ainda não estão lá, só neste contexto):

RF42, exibir painel (dashboard) com indicadores gerais: projetos em andamento, orçamentos pendentes, materiais em estoque baixo, custo total do mês.
RF43, exibir gráficos de faturamento e distribuição de custos por categoria (materiais, mão de obra, despesas, frete).

Esses dois ficam no Sprint 6 (dependem de Projetos, Orçamentos e Estoque já existirem), não mudam o cronograma.

## 6. Requisitos completos do sistema

### Requisitos Funcionais

Módulo 1, Gestão de Materiais e Estoque:
RF01 a RF10, cadastro de chapas, corrediças, dobradiças, suportes, parafusos, fitas de borda, colas, puxadores, LEDs e perfis para portas.
RF11, registrar entrada de materiais no estoque.
RF12, registrar saída de materiais do estoque.
RF13, leitura de código de barras/QR Code pra identificação automática.
RF14, atualizar quantidade automaticamente se o código já estiver cadastrado.
RF15, permitir cadastro rápido se o código lido não estiver cadastrado.
RF16, histórico de movimentações (entrada e saída) com data, hora e usuário responsável.
RF17, alerta de estoque mínimo.

Módulo 2, Gestão de Clientes e Projetos:
RF18, cadastrar clientes.
RF19, cadastrar projetos vinculados a um cliente.
RF20, cadastrar ambientes dentro de cada projeto.
RF21, classificar tipo de imóvel.
RF22, vincular materiais a um projeto com quantidade prevista.
RF23, verificar automaticamente disponibilidade de estoque ao vincular materiais.
RF24, reservar automaticamente materiais necessários, quando disponíveis.

Módulo 3, Gestão de Funcionários:
RF25, cadastrar funcionários (nome, função, foto opcional).
RF26, registrar horas extras mensais.
RF27, calcular automaticamente valor de horas extras.
RF28, funcionário visualizar projetos em andamento.
RF29, funcionário visualizar materiais vinculados ao projeto.
RF30, checklist digital dos materiais do projeto.
RF31, marcação parcial ou total no checklist.
RF32, baixa automática de estoque ao marcar material como utilizado.
RF33, registrar funcionário responsável pela confirmação do checklist, com data e hora.

Módulo 4, Orçamento e Custos:
RF34, registrar horas trabalhadas por funcionário em cada projeto.
RF35, calcular custo de mão de obra por projeto.
RF36, registrar despesas adicionais (frete, combustível, viagens).
RF37, calcular custo total de deslocamento.
RF38, calcular automaticamente metragem de fita de borda com base nas dimensões.
RF39, permitir definir quantos lados da peça recebem fita.
RF40, calcular automaticamente subtotal e total do orçamento.
RF41, calcular custo total do projeto (materiais + mão de obra + despesas).

Módulo 5, Dashboard e Indicadores (adicionado após o levantamento inicial, ver seção 5D):
RF42, exibir painel com indicadores gerais (projetos em andamento, orçamentos pendentes, materiais em estoque baixo, custo total do mês).
RF43, exibir gráficos de faturamento e distribuição de custos por categoria.

### Requisitos Não Funcionais

RNF01, sistema acessível via navegador web.
RNF02, autenticação por login e senha.
RNF03, níveis de acesso diferenciados (documento original cita só Administrador e Funcionário, ver divergência na seção 7).
RNF04, armazenar dados em banco relacional (documento original cita MySQL, decisão real foi PostgreSQL, ver seção 7).
RNF05, cálculos automáticos em tempo real na elaboração do orçamento.
RNF06, garantir que só usuários autenticados acessem as funcionalidades.
RNF07, registrar logs de ações críticas (movimentações de estoque, baixas automáticas, alterações de orçamento). Ainda não implementado.
RNF08, senhas armazenadas de forma criptografada. Já garantido nativamente pelo Laravel (hash bcrypt automático).
RNF09, resposta de cadastro/consulta em menos de 3 segundos.
RNF10, leitura de código de barras/QR Code deve processar identificação imediata.
RNF11, interface responsiva (desktop e mobile).
RNF12, interface intuitiva pros funcionários.
RNF13, garantir integridade dos dados, evitando inconsistências no estoque.
RNF14, impedir baixa de materiais quando a quantidade disponível for insuficiente.

## 7. Divergências entre o documento de requisitos original e as decisões reais do projeto

Essas divergências existem e ainda não foram corrigidas no texto do TCC, só na implementação. Avisar o usuário quando for atualizar a documentação:

- RNF04 cita MySQL, o projeto usa PostgreSQL de verdade. Decisão confirmada pelo usuário.
- RNF03 cita só dois perfis (Administrador e Funcionário), mas o caso de uso "Fazer Login" do mesmo documento já lista três atores (Administrador/Funcionário/Projetista), e as personas do projeto (Colaborador da Operação, Designer de Projetos, Administrador/Dono) também apontam pra três perfis. A implementação em andamento (ver seção 9) seguiu três perfis: `administrador`, `funcionario`, `projetista`.

## 8. Estrutura de pastas e convenções de código

```
app/Models/         Material.php, Estoque.php, Cliente.php, Projeto.php,
                     Ambiente.php, Funcionario.php, Checklist.php, Orcamento.php
app/Http/Controllers/  um controller por módulo, seguindo o mesmo nome do model
resources/views/    uma subpasta por módulo (materiais/, estoque/, clientes/, etc.)
database/migrations/   uma migration por tabela
routes/web.php      rotas agrupadas por módulo, com middleware de autenticação e de perfil
```

Convenções já em uso:
- Nomes de campos e tabelas em português, seguindo a redação dos próprios RF (ex. `nome`, `quantidade`, `valor`)
- Para criar um módulo novo: `./vendor/bin/sail artisan make:model NomeDoModel -mcr` (gera model, migration e controller resource junto)
- Controllers de cadastro simples não usam o método `show`, só `index`, `create`, `store`, `edit`, `update`, `destroy` (rotas com `Route::resource(...)->except('show')`)
- Validação feita direto no controller com `$request->validate([...])`, sem Form Requests separados até agora

## 9. Status atual, o que já está pronto e testado

- Ambiente Docker/Sail rodando, containers `mobgestor-laravel.test-1` e `mobgestor-pgsql-1`
- Banco `mobgestor` criado e confirmado via psql
- Bootstrap compilando corretamente (CSS ~230 KB, JS ~133 KB)
- Cadastro de usuário (`/register`) e login (`/login`) testados manualmente e funcionando
- Logout testado e funcionando (dependia do fix do `app.js`, já aplicado)
- RNF08 (senha criptografada) garantido pelo Laravel nativamente

## 10. Em andamento agora, RNF03 (níveis de acesso)

O código abaixo foi passado ao usuário na sessão anterior. Não está confirmado se ele já rodou e testou. Primeira coisa a fazer: perguntar ao usuário se os testes abaixo já foram feitos, e se não, executar você mesmo.

Migration (adiciona coluna `perfil` na tabela `users`, default `funcionario`):
```php
Schema::table('users', function (Blueprint $table) {
    $table->string('perfil')->default('funcionario')->after('email');
});
```

Model `User.php`, adicionar `perfil` ao `$fillable` e os métodos `isAdministrador()`, `isFuncionario()`, `isProjetista()`.

Middleware `VerificaPerfil` (`app/Http/Middleware/VerificaPerfil.php`):
```php
public function handle(Request $request, Closure $next, string ...$perfis): Response
{
    if (! $request->user() || ! in_array($request->user()->perfil, $perfis)) {
        abort(403, 'Você não tem permissão para acessar esta página.');
    }
    return $next($request);
}
```

Alias registrado em `bootstrap/app.php`, dentro do `withMiddleware`:
```php
$middleware->alias([
    'perfil' => \App\Http\Middleware\VerificaPerfil::class,
]);
```

Teste pendente: rota temporária `/teste-admin` com `middleware(['auth', 'perfil:administrador'])`, confirmar que só usuário com perfil administrador acessa, e que os demais recebem 403. Depois do teste confirmado, remover a rota temporária.

## 11. Cronograma e quadro de sprints

Cronograma do TCC (turma A confirmada):
- 02/09, prévia apresentação 75%
- 10 a 16/09, apresentações 75% (ensaio)
- 07/10, testes finais + revisão do artigo
- 21/10, revisão do artigo
- 23/10, entrega do artigo impresso
- 04/11 e 18/11, ensaios das apresentações finais
- 23/11 a 28/11, apresentações finais

O quadro de sprints está no ClickUp, no espaço "Espaço da equipe", pasta "MobGestor - TCC", com uma lista por sprint (Sprint 0 a Sprint 6), cada uma com as tasks correspondentes aos RF/RNF do módulo. Sprints 0 a 5 têm as tasks cadastradas, Sprint 6 (relatórios e V&V) precisa ser cadastrada manualmente pelo usuário ou pela integração quando o limite diário resetar.

Datas propostas por sprint (ajustadas pelo cronograma acima):
Sprint 0 (Setup e Autenticação), 01/09 a 04/09
Sprint 1 (Gestão de Materiais), 05/09 a 11/09
Sprint 2 (Movimentação de Estoque), 12/09 a 18/09
Sprint 3 (Clientes e Projetos), 19/09 a 25/09
Sprint 4 (Funcionários e Checklist), 26/09 a 02/10
Sprint 5 (Orçamento e Custos), 03/10 a 06/10
Sprint 6 (Relatórios e V&V), 07/10 a 20/10

## 12. Próximos passos, em ordem

1. RNF03 concluído e testado (5 testes automatizados passando), ver seção 10 pra detalhes do que foi implementado
2. Construir o layout base (sidebar + topo) reproduzindo `docs/prototipo/`, seção 5A e 5B
3. Sprint 1, tabela única `materiais` (seção 5C): `./vendor/bin/sail artisan make:model Material -mcr`, migration com os campos `nome`, `categoria`, `especificacao`, `unidade`, `estoque_atual`, `estoque_minimo`, `custo_unitario`, `localizacao`
4. View de listagem de materiais com filtro por categoria e formulário de cadastro, já usando o layout novo
5. Sprint 2 em diante, seguindo a ordem do ClickUp, RF11-RF17 (movimentação de estoque) passam a operar sobre essa tabela única também

## 13. O que ainda não existe no projeto

Além da autenticação padrão do `laravel/ui` e do RNF03 (perfis de acesso, já concluído e testado), nenhum model, controller, migration ou view dos módulos de Materiais, Estoque, Clientes, Projetos, Funcionários ou Orçamento foi criado ainda. O layout visual (sidebar) também não existe, o projeto ainda usa o layout padrão do `laravel/ui`. RNF07 (logs de ações críticas) não foi implementado. RF42 e RF43 (seção 5D) ainda não foram adicionados ao texto formal do documento de requisitos do TCC, só estão registrados aqui.
