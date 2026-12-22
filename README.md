# Sidney Santos Imóveis

Sistema para apresentar os imóveis do corretor Sidney Santos e organizar o trabalho do escritório: catálogo público, interessados, visitas e negociações.

O site e o painel ficam no mesmo projeto. A prioridade é uma ferramenta simples de aprender e rápida de usar no dia a dia.

## Situação

As Fases 1 a 10 estão concluídas. A Fase 11.1 acrescenta o cadastro da equipe e a Fase 11.2 separa a carteira de imóveis. O ambiente Docker sobe Nginx, PHP e MySQL. A equipe entra por `/login` e vê no painel os números reais da carteira, dos interessados, das visitas e das negociações. O site público lista só o que estiver publicado e disponível.

Um rascunho não tem página pública. Imóvel vendido ou alugado sai do catálogo e da home, e a página dele informa que não está mais disponível. A mensagem enviada pelo site vira um interessado, com a origem Site e o imóvel citado já vinculado, e abre uma negociação em Novo interessado.

## Decisões

| Tema | Escolha |
| --- | --- |
| Aplicação | Um projeto Laravel, com site público e painel no mesmo backend |
| Laravel | 13, versão estável atual, compatível com PHP 8.3 ou superior |
| PHP | 8.4 (imagem oficial `php:8.4-fpm-bookworm`) |
| Banco | MySQL 8.4 LTS (imagem oficial `mysql:8.4`) |
| HTTP | Nginx 1.28 (`nginx:1.28-alpine`) |
| Interface | Inertia 3, React 19, Tailwind CSS 4 e Vite 8 |
| Node | 24, somente no perfil `vite`, para o servidor de desenvolvimento do Vite |
| Idioma e fuso | Português do Brasil e `America/Sao_Paulo` |
| Papéis | Administrador, gerente e corretor, com policies do Laravel |
| Imóvel | Colunas para os dados comuns e um JSON validado para o que muda conforme a categoria |
| Fotos | Até 20 imagens, com ordem e capa. Até 12 MB por arquivo e 80 MB por envio |
| Exclusão | Exclusão lógica de imóveis, clientes, interessados, visitas, negociações e usuários |
| Senhas | Hash do Laravel. Nada de senha em texto puro |

O Laravel 13 é a versão estável com suporte de segurança até março de 2028. O PHP 8.4 está na faixa exigida por essa versão. O MySQL 8.4 é a linha LTS da série 8, com suporte estendido até 2032.

Campos que só fazem sentido para parte das categorias, como suítes ou área construída, ficam em `details` (JSON) e são validados no servidor conforme a categoria. Terreno não pede suíte. Casa não deixa de ter quartos e banheiros quando eles se aplicam.

## Fases

1. Planejamento e infraestrutura. Concluída.
2. Laravel, Inertia, React, Tailwind e Vite. Concluída.
3. Banco de dados e autenticação. Concluída.
4. Cadastro e gerenciamento de imóveis. Concluída.
5. Site público e catálogo. Concluída.
6. Clientes e interessados. Concluída.
7. Visitas e negociações. Concluída.
8. Dashboard e relatórios. Concluída.
9. Segurança, testes e otimização. Concluída.
10. Documentação final e preparação para produção. Concluída.
11. Gestão da equipe. Em andamento: 11.1 cadastro de corretores e 11.2 carteira de imóveis concluídas.

Cada fase foi concluída antes de a seguinte começar.

### Modelo previsto para a Fase 3

A estrutura pode ser ajustada na modelagem, quando as regras de cada tela estiverem fechadas.

- `users` — acesso ao painel, com papel e exclusão lógica.
- `properties` — dados do imóvel, publicação, disponibilidade e destaque.
- `property_images` — galeria, ordem e imagem principal.
- `property_features` — características reutilizáveis do imóvel.
- `clients` — pessoas cadastradas pelo corretor.
- `leads` — interessados, origem, faixa de preço e observações.
- `lead_interests` — vínculo do interessado com um ou mais imóveis.
- `visits` — data, horário, cliente, imóvel, situação e observações.
- `negotiations` — funil: novo interessado, em atendimento, visita agendada, em negociação, fechado e perdido.
- `negotiation_histories` — mudança de etapa, data e observação.
- `contact_histories` — contatos e alterações relevantes do atendimento.

Índices nos campos usados em busca: código, categoria, finalidade, cidade, bairro, valor e situação de publicação.

### O que cada fase entrega

**Fase 2.** Laravel 13 no diretório atual, com Inertia, React, Tailwind e Vite. A página provisória de status foi substituída pela home da aplicação. A chave da aplicação foi gerada no contêiner.

**Fase 3.** Papéis administrador e corretor, primeiro administrador criado pelo seeder, login com limite de cinco tentativas e rotas `/painel` protegidas. Usuários removidos ficam com exclusão lógica e deixam de entrar.

**Fase 4.** Cadastro, edição, consulta e exclusão lógica de imóveis no painel, com fotos, capa, destaque, publicação e campos conforme a categoria.

**Fase 5.** Home, catálogo com busca e filtros, página do imóvel, galeria, WhatsApp, formulário de interesse, página do corretor, contato, URL própria por imóvel publicado, sitemap e robots. O botão de WhatsApp e o e-mail público só aparecem quando `SITE_WHATSAPP` e `SITE_EMAIL` estão preenchidos.

**Fase 6.** Cadastro de clientes e interessados no painel, com telefone, WhatsApp, e-mail, origem, faixa de preço e observações. O interessado pode ser vinculado a um ou mais imóveis. O histórico guarda a mensagem do site, os contatos registrados e as alterações de cadastro. A exclusão é lógica.

**Fase 7.** Agenda de visitas ligadas a um cliente ou a um interessado e a um imóvel, com data, horário, situação e observação. O funil começa em Novo interessado e guarda cada mudança de etapa. A mensagem do site e o cadastro de um interessado no painel abrem uma negociação. A exclusão é lógica.

**Fase 8.** Painel inicial com os totais reais de imóveis, interessados, visitas agendadas e negociações em andamento, mais os últimos cadastros. Os relatórios agrupam situação, finalidade, origem, etapa do funil e próximas visitas. Registro excluído sai da conta.

**Fase 9.** O catálogo ganhou índice para a listagem pública e a lista de cidades fica em cache por uma hora, esvaziada quando um imóvel é gravado, excluído ou restaurado. As fotos continuam regravadas em JPG. O Nginx envia cabeçalhos de proteção e repassa ao PHP o esquema e o IP reais da conexão.

**Fase 10.** Este README descreve o sistema que ficou pronto e o roteiro para publicar com senhas próprias, HTTPS e os caches do Laravel.

**Fase 11.1.** O administrador cadastra corretores e gerentes em `/painel/corretores`. Nome, e-mail e senha ficam em `users`. CPF, telefone, WhatsApp, endereço, foto, CRECI, admissão, vínculo, comissão, gerente e observações ficam em `brokers`. O CRECI é único por estado. O formulário não aceita o perfil de administrador. Desativar grava `deactivated_at`, encerra a sessão e impede novo login; visitas, clientes e negociações permanecem. O gerente vê só os corretores ligados a ele. O corretor altera telefone, WhatsApp, endereço, nascimento, foto e observações da própria ficha.

**Fase 11.2.** Cada imóvel novo fica com quem o cadastrou. `properties.user_id` nulo continua sendo o acervo do escritório, visível e editável por quem está autenticado. O administrador vê todos os imóveis e pode indicar o responsável. O gerente vê o acervo, a própria carteira e a dos corretores ligados a ele. O corretor vê o acervo, os imóveis em que é responsável e os que receberam compartilhamento em `property_shares`. Compartilhar permite editar; excluir fica com o responsável, o administrador e o gerente de quem é responsável. O corretor não troca o responsável. O site público continua listando o que está publicado e disponível, sem olhar a carteira. Clientes, interessados, visitas e negociações seguem do escritório; um imóvel de outra carteira não pode ser escolhido nesses cadastros, e o código e o título dele não aparecem para quem não pode abrir a ficha. Os números de imóveis do painel e dos relatórios seguem a mesma carteira.

## Requisitos

- Docker e Docker Compose.
- Git.

PHP, Composer, Node, MySQL e Nginx rodam nos contêineres. Não é preciso instalá-los no sistema.

## Tecnologias

- PHP 8.4
- Laravel 13
- Inertia.js 3 e React 19
- Tailwind CSS 4 e Vite 8
- MySQL 8.4
- Nginx
- Docker Compose

## Instalação

Na raiz do projeto:

```bash
cp .env.example .env
docker compose up -d --build
```

O arquivo `.env` já pode existir na cópia de desenvolvimento. Nesse caso, o `cp` não é necessário.

Se `APP_KEY` estiver vazio, gere a chave, crie as tabelas do Laravel e publique os assets:

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose --profile vite run --rm node npm install
docker compose --profile vite run --rm node npm run build
```

Abra o endereço de `APP_URL` (no exemplo, `http://localhost:8080`). A home deve mostrar o nome Sidney Santos Imóveis.

Se a porta já estiver em uso, troque `APP_PORT` ou `FORWARD_DB_PORT`. Quando `APP_PORT` mudar, ajuste também `APP_URL`. Os dois precisam apontar para a mesma porta.

`UID` e `GID` devem ser os do usuário do sistema, para os arquivos criados pelo PHP continuarem editáveis. Os valores padrão são `1000` e `1000`. Depois de alterar esses números, reconstrua a imagem:

```bash
docker compose build --no-cache app
docker compose up -d
```

## Docker

| Serviço | Função | Porta no host |
| --- | --- | --- |
| `nginx` | Recebe o HTTP e fala com o PHP-FPM | `APP_PORT` (8080) |
| `app` | PHP 8.4 FPM, extensões e Composer | só na rede interna, porta 9000 |
| `mysql` | MySQL 8.4 | `FORWARD_DB_PORT` (3306) |
| `node` | Vite. Fica de fora do `up` padrão | `VITE_PORT` (5173), perfil `vite` |

A rede interna se chama `sidney`. Os dados do MySQL ficam no volume `mysql_data`. O código do projeto é montado em `/var/www/html`.

O Nginx enxerga o código em modo leitura. Quem grava arquivo é o PHP, com o mesmo usuário do host.

O MySQL só é considerado pronto depois do healthcheck. O PHP espera esse healthcheck. O Nginx espera o PHP aceitar conexão na porta 9000.

O contêiner `node` sobe apenas com o perfil, para o Vite de desenvolvimento:

```bash
docker compose --profile vite up
```

Ele escuta em `0.0.0.0` dentro da rede e o navegador no computador usa `localhost` na porta `VITE_PORT`. Sem esse perfil, a home usa os arquivos gerados por `npm run build`.

## Banco

O Compose cria o banco e o usuário da aplicação com os valores de `.env`.

| Variável | Uso | Padrão local |
| --- | --- | --- |
| `DB_DATABASE` | Nome do banco | `sidney_imoveis` |
| `DB_USERNAME` | Usuário da aplicação | `sidney` |
| `DB_PASSWORD` | Senha da aplicação | `sidney_dev` |
| `DB_ROOT_PASSWORD` | Root, somente no contêiner do MySQL | `sidney_root_dev` |

Dentro da rede Docker o host do banco é `mysql` e a porta é `3306`. `FORWARD_DB_PORT` é a porta publicada no computador, para um cliente gráfico. A aplicação nos contêineres continua usando a porta 3306.

Charset `utf8mb4`, collation `utf8mb4_unicode_ci`, fuso `-03:00`.

Essas senhas são de desenvolvimento. Troque-as antes de qualquer publicação.

## Comandos úteis

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f app
docker compose logs -f nginx
docker compose exec app php -v
docker compose exec app composer --version
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose --profile vite run --rm node npm run build
docker compose --profile vite up
docker compose exec mysql mysql -usidney -psidney_dev sidney_imoveis
docker compose down
```

`docker compose down` para os contêineres e mantém o volume do banco. Para apagar os dados locais do MySQL:

```bash
docker compose down -v
```

Artisan, Composer e a suíte de testes rodam dentro de `app`:

```bash
docker compose exec app php artisan test
```

## Estrutura de diretórios

```
.
├── app/
│   ├── Enums/
│   ├── Http/Controllers/
│   ├── Http/Middleware/HandleInertiaRequests.php
│   ├── Http/Requests/
│   ├── Models/
│   ├── Policies/
│   └── Services/
├── database/migrations/
├── database/seeders/AdminUserSeeder.php
├── docker/
│   ├── mysql/conf.d/custom.cnf
│   ├── nginx/default.conf
│   └── php/
├── resources/
│   ├── js/app.jsx
│   ├── js/Components/EmptyState.jsx
│   ├── js/Components/InterestForm.jsx
│   ├── js/Components/PropertyCard.jsx
│   ├── js/Components/Seo.jsx
│   ├── js/Layouts/PublicLayout.jsx
│   ├── js/Layouts/PanelLayout.jsx
│   ├── js/pages/Auth/Login.jsx
│   ├── js/pages/Home.jsx
│   ├── js/pages/Catalog.jsx
│   ├── js/pages/Property.jsx
│   ├── js/pages/About.jsx
│   ├── js/pages/Contact.jsx
│   ├── js/pages/Panel/Home.jsx
│   ├── js/pages/Panel/Brokers/
│   ├── js/pages/Panel/Contacts/
│   ├── js/pages/Panel/Negotiations/
│   ├── js/pages/Panel/Properties/
│   ├── js/pages/Panel/Reports/
│   ├── js/pages/Panel/Visits/
│   └── views/app.blade.php
├── routes/web.php
├── docker-compose.yml
├── Dockerfile
└── README.md
```

## Testes

```bash
docker compose exec app php artisan test
```

A suíte cobre autenticação, limite de tentativas, saída da sessão, exclusão lógica do usuário, permissão de administrar a equipe, cadastro, edição, listagem, foto, CRECI, ativação e desativação de corretores, carteira de imóveis, compartilhamento, cadastro e atualização de imóveis, publicação, fotos, site público, clientes, interessados, visitas, funil, indicadores, relatórios, validações e o acesso às rotas públicas e do painel. A lista de cidades do catálogo é conferida de novo depois que um anúncio sai do ar.

## Desenvolvimento

- Validação de escrita com Form Request.
- Consultas pelo Eloquent, com relacionamento e índice nos filtros.
- Policy em tudo que o painel altera.
- Service quando a mesma regra for usada em mais de um ponto. Regra que cabe em um único fluxo permanece perto desse fluxo.
- Componentes React reutilizáveis para formulário, listagem, estado vazio, confirmação e feedback.
- Rotas administrativas atrás de autenticação. O site público não recebe dado de cliente, lead ou negociação.
- Confirmação antes de excluir. Exclusão lógica onde o histórico precisa permanecer.
- Upload conferido no servidor: extensão, MIME, tamanho e dimensão. A foto é regravada como JPG.
- Segredos apenas em `.env`. O `.env` não entra no Git.
- A lista de cidades do catálogo fica em cache por uma hora e é esquecida quando um imóvel muda.
- O Nginx recusa enquadramento de outra origem, esconde o tipo adivinhado pelo navegador e entrega ao PHP o esquema e o IP da conexão, sem reaproveitar cabeçalhos enviados pelo visitante.

O `robots.txt` libera o site e bloqueia `/painel` e `/login`. O sitemap lista a home, o catálogo, o corretor, o contato e cada imóvel publicado.

## Acesso local

O primeiro administrador é criado por `php artisan db:seed` com `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` do `.env`. No exemplo local, o e-mail é `admin@localhost` e a senha é `sidney_admin_dev`. Troque a senha antes de expor o ambiente. Rodar o seeder de novo não altera a senha de quem já existe.

A entrada fica em `/login`. O painel fica em `/painel`. Quem não está autenticado volta para o login. Há três papéis: administrador, gerente e corretor. Os três entram no painel e cadastram imóveis, clientes, interessados, visitas e negociações. A carteira restringe os imóveis. Clientes, interessados, visitas e negociações continuam visíveis para a equipe.

O administrador cadastra a equipe em `/painel/corretores`. A ficha pede nome, telefone, e-mail de acesso, senha inicial, CRECI, estado do CRECI, admissão e percentual de comissão. CPF, nascimento, WhatsApp, endereço, fotografia, vínculo, observações e gerente são opcionais. Para desativar, abra a ficha e confirme Desativar. A pessoa deixa de entrar e o histórico fica. Ativar devolve o acesso com a mesma senha. O gerente consulta em Corretores apenas quem está sob a gestão dele. O corretor abre Meu perfil e atualiza contato, endereço, nascimento, foto e observações.

Os imóveis ficam em `/painel/imoveis`. O cadastro tem a seção Carteira, com o responsável e o compartilhamento. Um imóvel sem responsável permanece no acervo do escritório. Casa e apartamento pedem quartos e banheiros. Terreno pede a área total e não aceita quartos, suítes ou área construída. A foto é regravada como JPG, com no máximo 20 arquivos de 12 MB. Excluir um imóvel tira ele da lista e mantém o código reservado.

O site público fica em `/`. O catálogo fica em `/imoveis`, a página de cada imóvel publicado em `/imoveis/{slug}`, o corretor em `/sobre` e o contato em `/contato`. Só entra no catálogo e na home o imóvel publicado e disponível. `SITE_WHATSAPP` aceita o número com DDD, com ou sem o 55; vazio esconde o botão. `SITE_EMAIL` vazio esconde o e-mail. Os dois ficam no `.env`.

Clientes ficam em `/painel/clientes`. Interessados ficam em `/painel/interessados`. Uma mensagem do formulário público cria o interessado, registra o texto no histórico, vincula o imóvel citado e abre uma negociação em Novo interessado. O corretor pode incluir outros imóveis, anotar a faixa de preço e registrar cada contato. Excluir tira a pessoa da lista e conserva o histórico.

O painel inicial fica em `/painel`. Os cartões de imóveis contam só a carteira de quem entrou: acervo do escritório, imóveis sob sua responsabilidade, compartilhados e, no caso do gerente, os da equipe. O administrador vê o total do escritório. Interessados, novos contatos dos últimos 7 dias, visitas com situação agendada e negociações que ainda não estão em Fechado ou Perdido continuam no total do escritório. Abaixo entram os cinco imóveis da carteira e os cinco interessados mais recentes. Nas visitas, nas negociações, na ficha do interessado e nos relatórios, um imóvel de outra carteira aparece como “Imóvel de outra carteira”, sem código nem título. Ao salvar, o vínculo que a pessoa não pode ver permanece.

Relatórios ficam em `/painel/relatorios`. As listas separam imóveis por situação e finalidade, interessados por origem, negociações por etapa e visitas por situação. A página também mostra as próximas visitas que continuam agendadas.

Visitas ficam em `/painel/visitas`. A lista abre nas futuras; anteriores e todas ficam no filtro. Cada visita liga uma pessoa (cliente ou interessado) a um imóvel, com data, horário e situação: agendada, realizada ou cancelada.

Negociações ficam em `/painel/negociacoes`. As etapas são Novo interessado, Em atendimento, Visita agendada, Em negociação, Fechado e Perdido. Cada mudança fica no histórico, com data e observação. Fechado e Perdido registram a data de encerramento. Excluir tira a visita ou a negociação da lista.

## Publicação

O exemplo local usa HTTP, senhas de desenvolvimento e `APP_DEBUG=true`. Antes de expor o sistema:

1. Troque `DB_PASSWORD`, `DB_ROOT_PASSWORD` e `ADMIN_PASSWORD`. Rode o seeder só na primeira vez; uma segunda execução não troca a senha de quem já existe.
2. Defina `APP_ENV=production`, `APP_DEBUG=false` e `APP_URL` com o endereço público. Se o site estiver em HTTPS, defina `SESSION_SECURE_COOKIE=true`.
3. Preencha `SITE_WHATSAPP` e `SITE_EMAIL` somente se esses contatos puderem aparecer no site.
4. Gere os arquivos do navegador e os caches do Laravel dentro dos contêineres:

```bash
docker compose --profile vite run --rm node npm run build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

O painel continua em `/painel` e o login em `/login`. Os dois ficam fora do sitemap e bloqueados no `robots.txt`. Dados de clientes, interessados, visitas e negociações não entram nas páginas públicas. A exclusão lógica tira o registro da lista e conserva o histórico. Senhas ficam só com o hash do Laravel.

A policy de usuários distingue quem administra a equipe. A de corretores limita listagem, edição, perfil próprio e desativação. A de imóveis limita consulta, edição e exclusão à carteira. Uma conta desativada não entra, mesmo que a senha esteja correta.
