<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#F5F7F5"><title>Atacado Pulse — Inteligência de Vendas</title><link rel="stylesheet" href="assets/css/style.css?v=20260724-3"><script>document.documentElement.dataset.theme=localStorage.getItem('ap-theme')||(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light')</script></head><body><a class="skip-link" href="#overview">Ir para os indicadores</a>
<aside><div class="brand"><span class="logo">AP</span><div><strong>Atacado Pulse</strong><small>Inteligência de distribuição</small></div><button id="collapseSidebar" class="collapse-button" data-tooltip="Recolher menu" aria-label="Recolher menu">‹</button></div><div class="nav-search"><span>⌕</span><input id="navSearch" placeholder="Buscar no menu" aria-label="Buscar no menu"></div><nav><small class="nav-label">ANÁLISES</small><a class="active" href="#overview" data-label="Central"><i>⌂</i><span>Central</span></a><a href="#opportunities" data-label="Oportunidades"><i>⚡</i><span>Oportunidades</span></a><a href="#pendingManagement" data-label="Pendências"><i>◷</i><span>Pendências</span></a><a href="#goalsPanel" data-label="Metas"><i>◎</i><span>Metas</span></a><a href="#productIntelligence" data-label="Produtos"><i>▦</i><span>Produtos</span></a><a href="#evolution" data-label="Evolução"><i>↗</i><span>Evolução</span></a><a href="#ranking" data-label="Força de vendas"><i>★</i><span>Força de vendas</span></a><a href="#mix" data-label="Mix comercial"><i>▦</i><span>Mix comercial</span></a><a href="#customers" data-label="Carteira"><i>◎</i><span>Carteira</span></a><small class="nav-label favorite-label">FAVORITO</small><a href="#ranking" data-label="Ranking"><i>◇</i><span>Ranking comercial</span></a><button class="nav-button" id="openImport"><i>＋</i><span>Importar relatório</span></button></nav><div class="db-status"><span class="pulse"></span><div><b>Operação sincronizada</b><small id="databaseRange">Consultando período…</small></div></div></aside>
<main><div class="credit-header"><a class="developer-credit" href="https://port-appdev.vercel.app/" target="_blank" rel="noopener noreferrer" aria-label="Acessar portfólio de Pablo Henrique Rodrigues"><span class="developer-icon">&lt;/&gt;</span><span class="developer-copy"><small>Desenvolvido por</small><strong>Pablo Henrique Rodrigues</strong><em>PHP · MySQL · JavaScript</em></span><span class="developer-link">Portfólio <b>↗</b></span></a></div><header><div class="mobile-brand">AP</div><div class="title-group"><div class="breadcrumb"><span>Atacado Pulse</span><b>/</b><span>Sala de decisão</span></div><h1>Visão comercial do atacado</h1><p>Do movimento à ação: acompanhe o que vende, o que trava e onde crescer.</p></div><div class="header-actions"><span class="workspace-pill"><i></i><span>Filial 96</span></span><button class="command-trigger" id="openCommand" data-tooltip="Busca rápida (Ctrl K)"><span>⌕</span><b>Busca rápida</b><kbd>Ctrl K</kbd></button><button class="icon-button" id="themeToggle" data-tooltip="Alternar tema" aria-label="Alternar tema">◐</button><button class="icon-button" id="refresh" data-tooltip="Atualizar dados" aria-label="Atualizar dados">↻</button><button id="headerImport"><span>＋</span> Nova importação</button></div></header>
<section class="hero-filter"><div class="filter-copy"><span class="live-dot"></span><div><b>Análise em tempo real</b><small>Combine os filtros para explorar sua operação</small></div></div><div class="filters"><label>De<input id="from" type="date"></label><label>Até<input id="to" type="date"></label><label>Representante<select id="seller"><option value="">Toda a equipe</option></select></label><label>Etapa<select id="status"><option value="">Todas as etapas</option></select></label><button id="apply">Analisar</button><button class="clear" id="clear">Limpar</button></div></section>
<nav class="journey-nav" aria-label="Atalhos da análise"><a class="active" href="#overview"><span>01</span><div><b>Visão</b><small>Indicadores e ritmo</small></div></a><a href="#opportunities"><span>02</span><div><b>Ação</b><small>Oportunidades e pendências</small></div></a><a href="#goalsPanel"><span>03</span><div><b>Planejamento</b><small>Metas e projeções</small></div></a><a href="#productIntelligence"><span>04</span><div><b>Inteligência</b><small>Produtos e carteira</small></div></a></nav>
<div id="loading" class="skeleton-page"><div class="skeleton-grid"><i></i><i></i><i></i><i></i><i></i><i></i></div><div class="skeleton-panels"><i></i><i></i></div><span>Mapeando a operação comercial…</span></div><div id="error" class="state error" hidden><b>Não foi possível carregar os dados</b><span></span><button id="retryLoad">Tentar novamente</button></div>
<div id="content" hidden>
 <section class="metric-grid" id="overview">
  <article class="metric primary"><div class="metric-icon">$</div><div><span>Faturamento movimentado</span><strong id="revenue">—</strong><small id="growthLabel">Comparação indisponível</small></div><div class="metric-glow"></div></article>
  <article class="metric"><div class="metric-icon amber">◷</div><div><span>Carteira pendente</span><strong id="pendingRevenue">—</strong><small id="pendingShare">— do volume</small></div></article>
  <article class="metric"><div class="metric-icon blue">▤</div><div><span>Pedidos únicos</span><strong id="orders">—</strong><small id="skusOrder">— SKUs por pedido</small></div></article>
  <article class="metric"><div class="metric-icon purple">↗</div><div><span>Ticket médio</span><strong id="ticket">—</strong><small>Valor por pedido</small></div></article>
  <article class="metric"><div class="metric-icon green">▣</div><div><span>Unidades por pedido</span><strong id="unitsOrder">—</strong><small id="items">— unidades no total</small></div></article>
  <article class="metric"><div class="metric-icon cyan">↻</div><div><span>Recorrência da carteira</span><strong id="recurrence">—</strong><small id="recurringCustomers">— clientes recorrentes</small></div></article>
 </section>

 <section class="dashboard-grid" id="evolution"><article class="panel evolution-panel"><div class="panel-head"><div><span class="section-tag">RITMO DE VENDA</span><h2>Evolução do faturamento</h2><p>Comportamento do volume comercial no período</p></div><div class="tabs"><button class="tab active" data-chart="daily">Diário</button><button class="tab" data-chart="monthly">Mensal</button></div></div><canvas id="evolutionChart" height="310"></canvas><div class="chart-foot"><span><i class="legend-line"></i> Faturamento</span><b id="chartPeak">—</b></div></article>
 <article class="panel operation-card"><div class="panel-head"><div><span class="section-tag">FLUXO DO PEDIDO</span><h2>Carteira comercial</h2></div></div><div class="donut-stage"><canvas id="statusChart" width="220" height="220"></canvas><div class="donut-center"><strong id="invoicedRate">—</strong><span>faturado</span></div></div><div id="statusLegend" class="status-legend"></div><div class="operation-note"><span>⚡</span><p><b id="pipelineInsight">—</b><small>Potencial disponível na carteira pendente</small></p></div></article></section>

 <section class="panel seller-panel" id="ranking"><div class="panel-head"><div><span class="section-tag">FORÇA DE VENDAS</span><h2>Ranking de representantes</h2><p>Performance, cobertura e participação de cada vendedor</p></div><div class="panel-tools"><span id="sellerCountBadge">— ativos</span><div class="input-icon"><span>⌕</span><input id="search" placeholder="Buscar representante"></div></div></div><div class="table-wrap"><table><thead><tr><th>Posição</th><th>Representante</th><th class="sortable" data-sort="revenue">Faturamento <i>↕</i></th><th class="sortable" data-sort="orders">Pedidos <i>↕</i></th><th class="sortable" data-sort="clients">Clientes <i>↕</i></th><th class="sortable" data-sort="ticket">Ticket médio <i>↕</i></th><th>Share</th></tr></thead><tbody id="rankingBody"></tbody></table></div><div class="table-footer"><span id="rankingRange">—</span><div><button class="page-button" id="prevPage">‹</button><span id="pageInfo">—</span><button class="page-button" id="nextPage">›</button></div></div></section>

 <section class="insight-strip"><article><span>🏆</span><div><small>Líder do período</small><b id="leaderName">—</b></div><strong id="leaderRevenue">—</strong></article><article><span>📦</span><div><small>Maior dia de venda</small><b id="bestDay">—</b></div><strong id="bestDayRevenue">—</strong></article><article><span>🎯</span><div><small>Concentração Top 10</small><b id="concentration">—</b></div><strong>da receita</strong></article></section>

 <section class="analytics-grid" id="mix"><article class="panel"><div class="panel-head"><div><span class="section-tag">CESTA DO ATACADO</span><h2>Faixas de pedido</h2><p>Distribuição por valor de compra</p></div></div><div id="bucketList" class="bucket-list"></div></article><article class="panel"><div class="panel-head"><div><span class="section-tag">PULSO DA SEMANA</span><h2>Venda por dia</h2><p>Onde o volume ganha velocidade</p></div></div><div id="weekdayChart" class="weekday-chart"></div></article><article class="panel"><div class="panel-head"><div><span class="section-tag">COBERTURA</span><h2>Rotas comerciais</h2><p>Desempenho por rota de venda</p></div></div><div id="routeList" class="compact-list"></div></article></section>

 <section class="split-grid"><article class="panel"><div class="panel-head"><div><span class="section-tag">GIRO DE MIX</span><h2>Produtos em destaque</h2><p>Itens que mais movimentaram receita</p></div></div><div id="productList" class="rank-list"></div></article><article class="panel"><div class="panel-head"><div><span class="section-tag">INDÚSTRIA PARCEIRA</span><h2>Fornecedores líderes</h2><p>Participação na composição das vendas</p></div></div><div id="supplierList" class="rank-list"></div></article></section>

 <section class="panel opportunity-panel" id="opportunities">
  <div class="panel-head opportunity-head"><div><span class="section-tag">AÇÃO COMERCIAL</span><h2>Central de oportunidades</h2><p>Clientes que merecem contato, priorizados pelo histórico de compra.</p></div><span class="opportunity-reference">Base: <b id="opportunityReference">—</b></span></div>
  <div class="opportunity-summary">
   <article><span>Oportunidades</span><strong id="opportunityTotal">—</strong><small>clientes para atuação</small></article>
   <article class="danger"><span>Prioridade alta</span><strong id="opportunityHigh">—</strong><small>maior potencial histórico</small></article>
   <article class="warning"><span>Inativos 60+ dias</span><strong id="opportunityInactive">—</strong><small>precisam ser recuperados</small></article>
   <article class="success"><span>Potencial estimado</span><strong id="opportunityPotential">—</strong><small>referência mensal de recompra</small></article>
  </div>
  <div class="opportunity-toolbar">
   <div class="opportunity-tabs" id="opportunityTabs"><button class="active" data-type="all">Todas</button><button data-type="inactive">Inativos</button><button data-type="at_risk">Em risco</button><button data-type="one_time">Uma compra</button></div>
   <label>Prioridade<select id="opportunityPriority"><option value="">Todas</option><option value="high">Alta</option><option value="medium">Média</option></select></label>
   <div class="input-icon"><span>⌕</span><input id="opportunitySearch" placeholder="Buscar cliente ou vendedor"></div>
  </div>
  <div class="table-wrap"><table><thead><tr><th>Prioridade</th><th>Cliente</th><th>Responsável</th><th>Última compra</th><th>Sem comprar</th><th>Pedidos</th><th>Histórico</th><th>Potencial</th></tr></thead><tbody id="opportunityBody"></tbody></table></div>
  <div class="table-footer"><span id="opportunityRange">—</span><div><button class="page-button" id="opportunityPrev">‹</button><span id="opportunityPage">—</span><button class="page-button" id="opportunityNext">›</button></div></div>
 </section>

 <section class="panel pending-panel" id="pendingManagement">
  <div class="panel-head pending-head"><div><span class="section-tag">GESTÃO DE CARTEIRA</span><h2>Pedidos pendentes</h2><p>Acompanhe prazos, valores e responsáveis antes que a carteira envelheça.</p></div><span class="opportunity-reference">Base: <b id="pendingReference">—</b></span></div>
  <div class="pending-summary">
   <article><span>Carteira pendente</span><strong id="pendingTotalRevenue">—</strong><small id="pendingTotalOrders">— pedidos</small></article>
   <article class="attention"><span>Acima de 3 dias</span><strong id="pendingOver3">—</strong><small id="pendingOver3Revenue">—</small></article>
   <article class="critical"><span>Acima de 7 dias</span><strong id="pendingOver7">—</strong><small id="pendingOver7Revenue">—</small></article>
   <article><span>Tempo médio para faturar</span><strong id="pendingInvoiceDays">—</strong><small id="pendingInvoiceRate">— faturado</small></article>
  </div>
  <div class="pending-insights">
   <article class="pending-aging-card"><div class="profile-card-head"><div><span class="section-tag">ENVELHECIMENTO</span><h3>Idade da carteira</h3></div><b id="pendingAverageAge">—</b></div><div id="pendingAging" class="pending-aging"></div></article>
   <article class="pending-sellers-card"><div class="profile-card-head"><div><span class="section-tag">RESPONSÁVEIS</span><h3>Maiores carteiras pendentes</h3></div></div><div id="pendingSellers" class="pending-sellers"></div></article>
  </div>
  <div class="opportunity-toolbar pending-toolbar">
   <div class="opportunity-tabs" id="pendingTabs"><button class="active" data-alert="all">Todos</button><button data-alert="attention">4–7 dias</button><button data-alert="critical">8+ dias</button></div>
   <label>Vendedor<select id="pendingSeller"><option value="">Todos</option></select></label>
   <div class="input-icon"><span>⌕</span><input id="pendingSearch" placeholder="Buscar cliente ou pedido"></div>
  </div>
  <div class="table-wrap"><table><thead><tr><th>Alerta</th><th>Pedido</th><th>Cliente</th><th>Vendedor</th><th>Data</th><th>Idade</th><th>Itens</th><th>Valor</th></tr></thead><tbody id="pendingBody"></tbody></table></div>
  <div class="table-footer"><span id="pendingRange">—</span><div><button class="page-button" id="pendingPrev">‹</button><span id="pendingPage">—</span><button class="page-button" id="pendingNext">›</button></div></div>
 </section>

 <section class="panel goals-panel" id="goalsPanel">
  <div class="panel-head goals-head"><div><span class="section-tag">PLANEJAMENTO COMERCIAL</span><h2>Metas e projeções</h2><p>Acompanhe o ritmo do mês e antecipe o resultado de fechamento.</p></div><div class="goals-actions"><label>Mês<input id="goalsMonth" type="month"></label><button id="openGoalDialog">＋ Definir meta</button></div></div>
  <div id="partialMonthNotice" class="partial-month-notice" hidden><span>◷</span><p><b>Mês em andamento</b><small id="partialMonthText">—</small></p></div>
  <div class="goals-summary">
   <article><span>Realizado</span><strong id="goalsActual">—</strong><small id="goalsVolume">—</small></article>
   <article><span>Meta do mês</span><strong id="goalsTarget">—</strong><small id="goalsTargetSource">—</small></article>
   <article class="projection"><span>Projeção de fechamento</span><strong id="goalsProjection">—</strong><small id="goalsProjectionStatus">—</small></article>
   <article><span>Ritmo necessário</span><strong id="goalsRequiredDaily">—</strong><small id="goalsRemainingDays">—</small></article>
  </div>
  <div class="goal-progress-card"><div><span>Progresso da meta</span><strong id="goalsAttainment">—</strong></div><i><b id="goalsProgressBar"></b></i><p id="goalsPaceMessage">Cadastre uma meta para acompanhar o ritmo.</p></div>
  <article class="goal-team-card">
   <div class="profile-card-head goal-team-head"><div><span class="section-tag">EQUIPE COMERCIAL</span><h3>Metas por vendedor</h3><p>Realizado, projeção e ritmo necessário de cada integrante.</p></div><div class="input-icon"><span>⌕</span><input id="goalSellerSearch" placeholder="Buscar vendedor"></div></div>
   <div class="goal-team-insights"><span><b id="goalSellerCount">—</b> vendedores com meta</span><span><b id="goalSellerOnPace">—</b> projetados para atingir</span><span><b id="goalSellerTargetSum">—</b> meta distribuída</span></div>
   <div class="table-wrap"><table class="goal-team-table"><thead><tr><th>Posição</th><th>Vendedor</th><th>Realizado</th><th>Meta individual</th><th>Atingimento</th><th>Projeção</th><th>Ritmo necessário/dia</th><th>Situação</th></tr></thead><tbody id="goalSellerBody"></tbody></table></div>
   <div class="table-footer"><span id="goalSellerRange">—</span><div><button class="page-button" id="goalSellerPrev">‹</button><span id="goalSellerPage">—</span><button class="page-button" id="goalSellerNext">›</button></div></div>
  </article>
 </section>

 <section class="panel product-intelligence-panel" id="productIntelligence">
  <div class="panel-head"><div><span class="section-tag">INTELIGÊNCIA DE MIX</span><h2>Produtos e oportunidades</h2><p>Giro, tendência, concentração e combinações de cesta.</p></div><span class="opportunity-reference">Base: <b id="productReference">—</b></span></div>
  <div id="productIntelligenceLoading" class="profile-loading">Analisando o comportamento dos produtos…</div>
  <div id="productIntelligenceContent" hidden>
   <div class="product-summary"><article><span>Produtos analisados</span><strong id="productTotal">—</strong><small>SKUs no histórico</small></article><article class="success"><span>Com crescimento</span><strong id="productGrowing">—</strong><small>últimos 30 dias</small></article><article class="danger"><span>Em queda</span><strong id="productDeclining">—</strong><small>comparação de 30 dias</small></article><article class="warning"><span>Sem giro recente</span><strong id="productDormant">—</strong><small>sem venda em 30 dias</small></article></div>
   <div id="abcCards" class="abc-cards"></div>
   <div class="opportunity-toolbar product-toolbar"><div class="opportunity-tabs" id="productTabs"><button class="active" data-product-view="growing">Crescimento</button><button data-product-view="declining">Queda</button><button data-product-view="dormant">Sem giro</button><button data-product-view="all">Todos</button></div><label>Curva<select id="productAbcFilter"><option value="">Todas</option><option value="A">Curva A</option><option value="B">Curva B</option><option value="C">Curva C</option></select></label><div class="input-icon"><span>⌕</span><input id="productSearch" placeholder="Buscar produto ou fornecedor"></div></div>
   <div class="table-wrap"><table class="product-table"><thead><tr><th>Curva</th><th>Produto</th><th>Fornecedor</th><th>Últimos 30 dias</th><th>Período anterior</th><th>Variação</th><th>Última venda</th><th>Histórico</th></tr></thead><tbody id="productIntelligenceBody"></tbody></table></div>
   <div class="table-footer"><span id="productIntelligenceRange">—</span><div><button class="page-button" id="productIntelligencePrev">‹</button><span id="productIntelligencePage">—</span><button class="page-button" id="productIntelligenceNext">›</button></div></div>
   <div class="product-opportunity-grid">
    <article><div class="profile-card-head"><div><span class="section-tag">VENDA CRUZADA</span><h3>Combinações frequentes</h3><p>Produtos encontrados juntos nos pedidos recentes.</p></div></div><div id="productPairs" class="product-pairs"></div></article>
    <article><div class="profile-card-head"><div><span class="section-tag">COBERTURA</span><h3>Oportunidades por fornecedor</h3><p>Clientes ainda não alcançados pelos principais parceiros.</p></div></div><div id="supplierOpportunities" class="supplier-opportunities"></div></article>
   </div>
  </div>
 </section>

 <section class="panel" id="customers"><div class="panel-head"><div><span class="section-tag">CARTEIRA DE CLIENTES</span><h2>Clientes de maior movimento</h2><p>Contas estratégicas por valor comprado</p></div><div class="portfolio-badge"><span>◎</span><div><b id="clients">—</b><small>clientes ativos</small></div></div></div><div class="table-wrap"><table><thead><tr><th>Posição</th><th>Cliente</th><th>Documento</th><th>Pedidos</th><th>Faturamento</th><th>Perfil</th></tr></thead><tbody id="customerBody"></tbody></table></div></section>
 <section class="footer-summary"><div><span>Filiais no período</span><div id="branchChips"></div></div><div><span>Canais de venda</span><div id="sellerTypeChips"></div></div><p>Atacado Pulse <b>•</b> Dados consolidados do MySQL</p></section>
</div></main>
<nav class="mobile-dock" aria-label="Navegação móvel"><a class="active" href="#overview"><i>⌂</i><span>Início</span></a><a href="#opportunities"><i>⚡</i><span>Ação</span></a><a href="#goalsPanel"><i>◎</i><span>Metas</span></a><a href="#productIntelligence"><i>▦</i><span>Produtos</span></a><button id="mobileSearch" aria-label="Abrir busca rápida"><i>⌕</i><span>Buscar</span></button></nav>
<dialog id="goalDialog" class="goal-dialog">
 <form method="dialog" class="dialog-head"><div><span class="section-tag">PLANEJAMENTO</span><h2>Definir meta mensal</h2><p>Cadastre ou atualize a meta da empresa, filial ou vendedor.</p></div><button class="close" aria-label="Fechar">×</button></form>
 <div class="goal-form">
  <label>Mês<input id="goalMonth" type="month"></label>
  <label>Nível<select id="goalScope"><option value="company">Empresa</option><option value="branch">Filial</option><option value="seller">Vendedor</option></select></label>
  <label id="goalKeyLabel" hidden>Responsável<select id="goalScopeKey"></select></label>
  <label>Valor da meta (R$)<input id="goalTarget" type="number" min="0" step="0.01" placeholder="Ex.: 30000000"></label>
  <p class="goal-form-hint">Informe zero para remover uma meta cadastrada.</p>
  <button id="saveGoal" type="button"><span class="button-label">Salvar meta</span></button>
  <div id="goalResult"></div>
 </div>
</dialog>
<dialog id="clientProfileDialog" class="client-profile-dialog">
 <form method="dialog" class="dialog-head profile-dialog-head"><div><span class="section-tag">VISÃO 360° DO CLIENTE</span><h2 id="profileName">Carregando cliente…</h2><p><span id="profileDocument">—</span> <b>•</b> Responsável: <span id="profileSeller">—</span></p></div><button class="close" aria-label="Fechar">×</button></form>
 <div id="profileLoading" class="profile-loading">Consolidando o histórico do cliente…</div>
 <div id="profileError" class="notice error" hidden></div>
 <div id="profileContent" hidden>
  <section class="profile-hero">
   <div class="profile-segment"><span>Segmento RFM</span><strong id="profileSegment">—</strong><small id="profileRfm">—</small></div>
   <article><span>Faturamento histórico</span><strong id="profileRevenue">—</strong><small id="profilePeriod">—</small></article>
   <article><span>Pedidos</span><strong id="profileOrders">—</strong><small id="profileFrequency">—</small></article>
   <article><span>Ticket médio</span><strong id="profileTicket">—</strong><small id="profileItems">—</small></article>
   <article class="pending"><span>Carteira pendente</span><strong id="profilePending">—</strong><small id="profilePendingOrders">—</small></article>
  </section>
  <section class="profile-grid">
   <article class="profile-card"><div class="profile-card-head"><div><span class="section-tag">COMPORTAMENTO</span><h3>Histórico mensal</h3></div><b id="profileLastOrder">—</b></div><div id="profileMonthly" class="profile-monthly"></div></article>
   <article class="profile-card"><div class="profile-card-head"><div><span class="section-tag">FLUXO</span><h3>Situação dos pedidos</h3></div></div><div id="profileStatuses" class="profile-statuses"></div></article>
  </section>
  <section class="profile-grid">
   <article class="profile-card"><div class="profile-card-head"><div><span class="section-tag">PREFERÊNCIAS</span><h3>Produtos mais comprados</h3></div></div><div id="profileProducts" class="profile-list"></div></article>
   <article class="profile-card"><div class="profile-card-head"><div><span class="section-tag">INDÚSTRIAS</span><h3>Fornecedores preferidos</h3></div></div><div id="profileSuppliers" class="profile-list"></div></article>
  </section>
  <section class="profile-card"><div class="profile-card-head"><div><span class="section-tag">ÚLTIMAS MOVIMENTAÇÕES</span><h3>Pedidos recentes</h3></div></div><div class="table-wrap"><table><thead><tr><th>Pedido</th><th>Data</th><th>Situação</th><th>Itens</th><th>SKUs</th><th>Valor</th></tr></thead><tbody id="profileOrdersBody"></tbody></table></div></section>
 </div>
</dialog>
<dialog id="importDialog"><form method="dialog" class="dialog-head"><div><span class="section-tag">CARGA DE DADOS</span><h2>Importar relatório de vendas</h2><p>Adicione novos períodos ao histórico sem duplicar registros.</p></div><button class="close" aria-label="Fechar">×</button></form><div class="upload-zone" id="dropZone"><input type="file" id="csvFile" accept=".csv,text/csv"><div class="upload-icon">⇧</div><strong>Arraste o CSV ou clique para selecionar</strong><span>Relatórios de até 80 MB</span></div><button id="startImport" disabled><span class="button-label">Processar relatório</span></button><div id="importProgress" hidden><div class="progress"><i></i></div><p>Validando e consolidando vendas…</p></div><div id="importResult"></div><section class="history"><h3>Últimas cargas</h3><div id="importHistory"></div></section></dialog>
<dialog id="commandDialog" class="command-dialog"><div class="command-box"><div class="command-input"><span>⌕</span><input id="globalSearch" placeholder="Ir para uma seção ou buscar representante…" autocomplete="off"><kbd>ESC</kbd></div><div id="commandResults" class="command-results"></div><small><b>↑ ↓</b> navegar <b>Enter</b> selecionar <b>Esc</b> fechar</small></div></dialog>
<div id="toastRegion" class="toast-region" aria-live="polite"></div>
<script>window.ATACADO_PULSE=<?=json_encode(array('user'=>$currentUser,'csrf'=>$csrf),JSON_UNESCAPED_UNICODE)?>;</script><script src="assets/js/app.js?v=20260728-1"></script></body></html>
