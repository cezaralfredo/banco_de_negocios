<?php
declare(strict_types=1);

/*
 * Conteúdo fictício de demonstração (empresas, anúncios, notícias, páginas, banners e identidade visual).
 *
 * Instalado automaticamente UMA vez pela atualização de schema (ver demo_conteudo_auto() em ensure_schema).
 * Também pode ser executado manualmente:
 *   php sql/demo_conteudo.php            → instala/atualiza o conteúdo de demonstração
 *   php sql/demo_conteudo.php --remover  → remove o que foi criado e restaura os textos/configurações anteriores
 *
 * Registros são localizados pelo slug e atualizados (idempotente).
 * Imagens: assets/img/demo/. Todas as empresas, valores, editais e notícias são FICTÍCIOS.
 */

/**
 * Instala a demonstração na primeira vez que o schema é atualizado.
 * Não reinstala se já foi instalada (manual ou automaticamente) nem depois de um --remover.
 */
function demo_conteudo_auto(PDO $pdo): void
{
    if (setting($pdo, 'demo_conteudo_auto', '') !== '') return;
    try {
        if (setting($pdo, 'demo_conteudo_backup', '') === '') demo_conteudo($pdo);
        save_setting($pdo, 'demo_conteudo_auto', date('c'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[demo_conteudo] instalação automática falhou: ' . $e->getMessage());
    }
}

/** Instala (ou, com $remover, desfaz) o conteúdo de demonstração. Retorna uma mensagem de resumo. */
function demo_conteudo(PDO $pdo, bool $remover = false): string
{
$IMG = 'assets/img/demo/';
/* ---------------------------------------------------------------- dados */

$categorias = [
    // slug => [nome, ícone, destaque]
    'investimentos' => ['Investimentos', 'grafico', 1],
    'startups'      => ['Startups', 'foguete', 1],
    'franquias'     => ['Franquias', 'loja', 1],
    'comercio'      => ['Comércio', 'sacola', 1],
    'servicos'      => ['Serviços', 'ferramenta', 1],
    'parcerias'     => ['Parcerias', 'aperto', 1],
    'editais'       => ['Editais', 'documento', 1],
    'tecnologia'    => ['Tecnologia', 'chip', 1],
    'consultoria'   => ['Consultoria', 'maleta', 1],
];
// Categorias já existentes que saem da vitrine da home (continuam disponíveis na listagem completa)
$categoriasSecundarias = ['design' => 'texto', 'direito' => 'balanca', 'marketing' => 'megafone', 'financas' => 'moedas', 'educacao' => 'livro', 'saude' => 'coracao'];

$anuncios = [
    // slug => [título, categoria, tipo, local, avaliação, imagem-base, descrição]
    'aurora-capital-investimentos' => ['Aurora Capital Investimentos', 'investimentos', 'servico', 'Fortaleza - CE', 4.9, 'aurora',
        "Gestora independente especializada em empresas de médio porte do Nordeste. Estamos selecionando negócios com faturamento entre R\$ 5 milhões e R\$ 40 milhões ao ano para aportes de expansão, sucessão familiar e reestruturação.\n\nO que oferecemos: capital de crescimento, assento no conselho, apoio em governança e acesso à nossa rede de coinvestidores.\n\nPara apresentar seu negócio, envie o resumo executivo pelo perfil."],
    'rede-sabor-da-terra-franquias' => ['Rede Sabor da Terra', 'franquias', 'produto', 'Fortaleza - CE', 4.8, 'sabor',
        "Franquia de culinária regional com 27 unidades em operação no Ceará, Rio Grande do Norte e Piauí. Cardápio enxuto, cozinha padronizada e central de compras própria.\n\nInvestimento inicial a partir de R\$ 180 mil (quiosque) e R\$ 340 mil (loja de rua). Prazo médio de retorno: 24 a 30 meses. Treinamento de 30 dias e suporte de campo na inauguração."],
    'nexoagro-tech-rodada-seed' => ['NexoAgro Tech', 'startups', 'servico', 'Juazeiro do Norte - CE', 4.7, 'nexoagro',
        "Startup de agricultura de precisão que usa sensores de baixo custo e previsão climática para reduzir em até 30% o consumo de água na irrigação de pequenas propriedades.\n\nBuscamos R\$ 1,5 milhão em rodada seed (82% já comprometido) para expandir a operação para o Vale do São Francisco. 1.100 produtores ativos e receita recorrente crescendo 12% ao mês."],
    'edital-inova-nordeste-2027' => ['Edital Inova Nordeste 2027', 'editais', 'servico', 'Recife - PE', 5.0, 'inova',
        "Chamada pública para startups e pequenas empresas inovadoras dos nove estados do Nordeste. Serão selecionados 40 projetos para um programa de aceleração de seis meses, com apoio financeiro de até R\$ 120 mil por empresa, mentorias e acesso a compradores corporativos.\n\nInscrições até 30 de janeiro. Documentos exigidos e regulamento completo no perfil."],
    'logprime-parceiros-ultima-milha' => ['LogPrime Distribuição', 'parcerias', 'servico', 'Caucaia - CE', 4.6, 'logprime',
        "Operadora logística com centro de distribuição próprio na Região Metropolitana de Fortaleza procura parceiros para entregas de última milha em 14 cidades do interior.\n\nBuscamos transportadoras e empreendedores com frota própria (vans ou utilitários). Contrato de exclusividade regional, volume mínimo garantido e pagamento quinzenal."],
    'conveniencia-meireles-passo-o-ponto' => ['Conveniência Meireles — Passo o ponto', 'comercio', 'produto', 'Fortaleza - CE', 4.5, 'conveniencia',
        "Loja de conveniência em funcionamento há 6 anos, em esquina de grande movimento no Meireles, a duas quadras da Beira-Mar. Faturamento médio de R\$ 95 mil/mês, equipe treinada de 7 pessoas e contrato de locação vigente até 2031.\n\nVenda inclui equipamentos, estoque, mobiliário e marca. Motivo: mudança de cidade dos sócios."],
    'prisma-contabil-empresas' => ['Prisma Contábil', 'servicos', 'servico', 'Fortaleza - CE', 4.9, 'prisma',
        "Contabilidade consultiva para pequenas e médias empresas: abertura de empresas, planejamento tributário, folha de pagamento e BPO financeiro.\n\nMais de 320 empresas atendidas e equipe especializada em comércio, serviços e startups. Primeira reunião de diagnóstico sem custo para membros do Banco de Negócios."],
    'vertice-consultoria-fusoes-aquisicoes' => ['Vértice Consultoria Empresarial', 'consultoria', 'servico', 'Natal - RN', 4.8, 'vertice',
        "Assessoria em fusões e aquisições, valuation e preparação de empresas para captação. 62 operações concluídas na região desde 2015.\n\nAtendemos empresários que desejam vender participação, comprar concorrentes ou trazer um sócio investidor, do diagnóstico ao fechamento."],
    'codeflow-programa-revendas' => ['Codeflow Sistemas', 'tecnologia', 'produto', 'Fortaleza - CE', 4.7, 'codeflow',
        "Sistema de gestão (ERP) na nuvem para varejo e distribuição, com emissão fiscal, estoque, financeiro e loja virtual integrados.\n\nProgramas de revenda e indicação abertos para consultores e empresas de TI: margem recorrente de 30%, treinamento certificado e ambiente de demonstração gratuito."],
    'vida-plena-chamada-fornecedores' => ['Chamada de Fornecedores — Rede Vida Plena', 'editais', 'servico', 'Fortaleza - CE', 4.8, 'vidaplena',
        "Rede hospitalar com quatro unidades abre processo de qualificação de fornecedores locais em 8 lotes: alimentação, lavanderia, manutenção predial, limpeza, materiais de escritório, uniformes, transporte e TI.\n\nPrioridade para micro e pequenas empresas do Ceará. Envio de propostas até 15 de fevereiro."],
    'odontomais-franquia-odontologica' => ['OdontoMais Franquias', 'franquias', 'servico', 'Sobral - CE', 4.6, 'odontomais',
        "Franquia de clínicas odontológicas populares com 19 unidades. Modelo com agenda digital, central de crédito para pacientes e compras centralizadas.\n\nInvestimento a partir de R\$ 290 mil, com previsão de retorno em 24 meses. Procuramos franqueados investidores e cirurgiões-dentistas empreendedores."],
    'solar-sertao-coinvestimento' => ['Solar Sertão Energia', 'investimentos', 'servico', 'Quixadá - CE', 4.8, 'solar',
        "Projeto de usina fotovoltaica de 5 MWp em geração distribuída, com terreno e licenças já obtidos. Buscamos coinvestidores para cotas a partir de R\$ 250 mil.\n\nContratos de energia de 15 anos com empresas locais e retorno projetado de 16% ao ano. Relatório técnico e estudo de viabilidade disponíveis mediante acordo de confidencialidade."],
];
$destaques = ['aurora-capital-investimentos', 'rede-sabor-da-terra-franquias', 'nexoagro-tech-rodada-seed', 'edital-inova-nordeste-2027'];

$posts = [
    'aurora-capital-investimentos' => [['Abrimos a seleção do segundo semestre', 'Estamos recebendo resumos executivos de empresas dos setores de saúde, educação, logística e alimentos. Análise inicial em até 15 dias.']],
    'nexoagro-tech-rodada-seed' => [['Chegamos a 1.100 produtores ativos', 'A NexoAgro ultrapassou a marca de mil produtores atendidos no Cariri e iniciou testes no Vale do São Francisco.'],
                                     ['Rodada seed com 82% comprometidos', 'Ainda há espaço para investidores-anjo com tíquete a partir de R$ 50 mil.']],
];

$p = fn(string ...$parts) => implode("\n", $parts);

$noticias = [
    // slug => [título, resumo, imagem, autor, dias atrás, destaque, conteúdo]
    'banco-de-negocios-lanca-vitrine-de-editais' => ['Banco de Negócios lança vitrine de editais para pequenas empresas',
        'Nova seção reúne chamadas públicas, programas de aceleração e processos de compra de grandes empresas, com prazos e requisitos em um só lugar.',
        'noticia-editais', 'Redação Banco de Negócios', 1, 1, $p(
        '<p>A partir desta semana, empreendedores cadastrados no Banco de Negócios passam a contar com uma vitrine dedicada a <strong>editais e chamadas públicas</strong>. A seção reúne programas de fomento, aceleração e qualificação de fornecedores, organizados por prazo de inscrição, valor e setor.</p>',
        '<h2>O que muda para o empreendedor</h2>',
        '<p>Antes espalhadas em diferentes portais, as oportunidades agora podem ser filtradas por estado, porte de empresa e tipo de apoio. Cada edital traz um resumo dos requisitos, a documentação exigida e um contato direto com a organização responsável.</p>',
        '<ul><li>Filtros por prazo, setor e valor do apoio;</li><li>Resumo dos critérios de seleção em linguagem simples;</li><li>Contato direto com o responsável pela chamada.</li></ul>',
        '<h2>Para quem publica</h2>',
        '<p>Instituições, associações e empresas que desejam divulgar chamadas podem cadastrar seus editais gratuitamente na categoria <em>Editais</em>. A publicação passa por uma verificação antes de ir ao ar.</p>')],
    'investimento-anjo-cresce-no-nordeste' => ['Investimento-anjo cresce no Nordeste e aproxima startups de novos mercados',
        'Levantamento com investidores da plataforma aponta alta de 38% no número de aportes em startups da região ao longo de 2026.',
        'noticia-anjo', 'Marina Albuquerque', 4, 0, $p(
        '<p>O número de aportes de investidores-anjo em startups nordestinas cresceu <strong>38% em 2026</strong>, segundo levantamento feito com os investidores cadastrados no Banco de Negócios. Agtechs, healthtechs e soluções para o varejo concentraram a maior parte dos negócios.</p>',
        '<h2>Tíquetes menores, mais investidores</h2>',
        '<p>A principal mudança está no perfil dos aportes: grupos de investidores passaram a dividir rodadas, com tíquetes individuais a partir de R$ 25 mil. Para as startups, isso significa acesso a uma rede maior de mentores e contatos comerciais.</p>',
        '<blockquote>“O investidor regional conhece o mercado e abre portas que o capital de fora não abre”, afirma um dos investidores entrevistados.</blockquote>',
        '<h2>Como se destacar</h2>',
        '<p>Startups com métricas claras de tração, equipe dedicada e um plano de uso dos recursos bem definido continuam sendo as mais procuradas.</p>')],
    'franquias-de-alimentacao-lideram-procura' => ['Franquias de alimentação lideram a procura na plataforma',
        'Redes de culinária regional, cafeterias e quiosques respondem por quase metade das buscas na categoria Franquias.',
        'noticia-franquias', 'Rafael Menezes', 8, 0, $p(
        '<p>As franquias de alimentação seguem como as mais procuradas por quem quer empreender. Na categoria <em>Franquias</em> do Banco de Negócios, elas responderam por <strong>46% das buscas</strong> nos últimos seis meses.</p>',
        '<h2>Modelos compactos em alta</h2>',
        '<p>Quiosques e lojas de até 40 m² ganharam espaço por exigirem investimento inicial menor e permitirem operação com equipes reduzidas. Redes de culinária regional também chamam atenção pela identificação com o público local.</p>',
        '<h2>Antes de assinar</h2>',
        '<ul><li>Leia com atenção a Circular de Oferta de Franquia;</li><li>Converse com franqueados que já operam a marca;</li><li>Simule o capital de giro necessário para os primeiros 12 meses.</li></ul>')],
    'como-preparar-sua-empresa-para-um-investidor' => ['Como preparar sua empresa para receber um investidor: 7 passos',
        'Organizar as finanças, formalizar acordos entre sócios e saber explicar o uso dos recursos estão entre os pontos mais avaliados.',
        'noticia-investidor', 'Equipe de Conteúdo', 12, 0, $p(
        '<p>Receber um investidor vai muito além de uma boa apresentação. Reunimos os pontos que gestores e investidores-anjo da plataforma mais observam antes de fechar negócio.</p>',
        '<h2>Os 7 passos</h2>',
        '<ol><li><strong>Finanças organizadas:</strong> demonstrativos dos últimos 24 meses e fluxo de caixa projetado.</li><li><strong>Acordo de sócios:</strong> regras claras de decisão, saída e participação.</li><li><strong>Métricas do negócio:</strong> margem, ticket médio, recorrência e custo de aquisição de clientes.</li><li><strong>Uso dos recursos:</strong> quanto vai para cada área e o que se espera em retorno.</li><li><strong>Regularidade fiscal e trabalhista:</strong> certidões em dia evitam surpresas.</li><li><strong>Equipe:</strong> quem são as pessoas-chave e como estão comprometidas.</li><li><strong>Valuation realista:</strong> baseado em dados e comparáveis de mercado.</li></ol>',
        '<p>Empresas que chegam preparadas encurtam o processo de análise, a chamada <em>due diligence</em>, em até 40%.</p>')],
    'rodada-de-negocios-reune-40-empresas-em-fortaleza' => ['Rodada de negócios reúne 40 empresas em Fortaleza',
        'Encontro promovido pelo Banco de Negócios gerou mais de 180 reuniões entre compradores, fornecedores e investidores.',
        'noticia-rodada', 'Redação Banco de Negócios', 16, 0, $p(
        '<p>A primeira rodada de negócios presencial do Banco de Negócios reuniu <strong>40 empresas</strong> em Fortaleza. Ao longo de um dia, foram realizadas mais de 180 reuniões de 20 minutos entre compradores, fornecedores e investidores.</p>',
        '<h2>Resultados</h2>',
        '<p>Segundo os participantes, as conversas devem gerar contratos estimados em R$ 6 milhões nos próximos meses, principalmente nos setores de alimentação, logística e tecnologia.</p>',
        '<h2>Próximas edições</h2>',
        '<p>Novas rodadas estão previstas para Natal e Teresina no primeiro semestre. Empresas cadastradas na plataforma terão prioridade nas inscrições.</p>')],
    'edital-oferece-ate-150-mil-para-inovacao-no-varejo' => ['Novo edital oferece até R$ 150 mil para inovação no varejo',
        'Programa vai apoiar pequenos varejistas na adoção de vendas on-line, meios de pagamento digitais e gestão de estoque.',
        'noticia-varejo', 'Marina Albuquerque', 21, 0, $p(
        '<p>Pequenos e médios varejistas do Nordeste podem se inscrever em um novo programa de apoio à inovação, com recursos de <strong>até R$ 150 mil por empresa</strong> para projetos de digitalização.</p>',
        '<h2>Quem pode participar</h2>',
        '<ul><li>Micro e pequenas empresas do comércio varejista;</li><li>Com pelo menos 12 meses de funcionamento;</li><li>Com sede em um dos estados do Nordeste.</li></ul>',
        '<h2>Como se inscrever</h2>',
        '<p>O edital completo e a lista de documentos estão disponíveis na categoria <em>Editais</em> do Banco de Negócios.</p>')],
];

$paginas = [
    // slug => [título, imagem, ordem, conteúdo]
    'sobre-nos' => ['Sobre nós', 'pagina-sobre', 10, $p(
        '<p>O <strong>Banco de Negócios</strong> é uma plataforma que conecta empreendedores, investidores, franqueadoras e instituições de fomento. Nascemos em Fortaleza com um objetivo simples: fazer com que boas oportunidades encontrem as pessoas certas.</p>',
        '<h2>O que fazemos</h2>',
        '<p>Reunimos em um só lugar oportunidades de investimento, franquias, pontos comerciais, parcerias e editais. Cada anúncio passa por verificação antes de ser publicado, e os anunciantes recebem avaliações da comunidade.</p>',
        '<h2>Nossos números</h2>',
        '<ul><li><strong>+ 1.200</strong> negócios cadastrados;</li><li><strong>+ 350</strong> investidores e compradores ativos;</li><li><strong>9 estados</strong> do Nordeste atendidos.</li></ul>',
        '<h2>Missão, visão e valores</h2>',
        '<p><strong>Missão:</strong> aproximar pessoas e negócios para gerar crescimento econômico regional.<br><strong>Visão:</strong> ser a principal vitrine de oportunidades de negócio do Nordeste.<br><strong>Valores:</strong> transparência, confiança, simplicidade e colaboração.</p>')],
    'como-funciona' => ['Como funciona', 'pagina-como-funciona', 20, $p(
        '<p>Publicar ou encontrar uma oportunidade no Banco de Negócios leva poucos minutos.</p>',
        '<h2>1. Crie sua conta</h2>',
        '<p>Cadastre-se gratuitamente com seu e-mail e os dados básicos da sua empresa.</p>',
        '<h2>2. Publique sua oportunidade</h2>',
        '<p>Escolha a categoria (investimento, franquia, ponto comercial, parceria, edital ou serviço), descreva o negócio e adicione imagens. Nossa equipe revisa o anúncio em até um dia útil.</p>',
        '<h2>3. Receba contatos qualificados</h2>',
        '<p>Interessados falam com você diretamente pelo perfil ou pelo WhatsApp. Você acompanha as visitas e mantém o anúncio sempre atualizado com novidades.</p>',
        '<h2>Para quem procura</h2>',
        '<p>Use a busca por categoria, cidade ou palavra-chave, filtre pelo tipo de oportunidade e salve os anúncios que mais interessam.</p>')],
    'anuncie-conosco' => ['Anuncie conosco', 'pagina-como-funciona', 30, $p(
        '<p>Dê visibilidade ao seu negócio para milhares de empreendedores e investidores da região.</p>',
        '<h2>Planos</h2>',
        '<table><thead><tr><th>Plano</th><th>Inclui</th><th>Valor</th></tr></thead><tbody>',
        '<tr><td><strong>Essencial</strong></td><td>1 anúncio, perfil da empresa e contato por WhatsApp</td><td>Gratuito</td></tr>',
        '<tr><td><strong>Profissional</strong></td><td>Até 5 anúncios, publicações no perfil e relatório de visitas</td><td>R$ 89/mês</td></tr>',
        '<tr><td><strong>Destaque</strong></td><td>Anúncios na página inicial e no banner, selo verificado</td><td>R$ 249/mês</td></tr>',
        '</tbody></table>',
        '<p>Valores ilustrativos para demonstração. Fale com nossa equipe comercial pelo e-mail <a href="mailto:comercial@bancodenegocios.com.br">comercial@bancodenegocios.com.br</a>.</p>')],
    'perguntas-frequentes' => ['Perguntas frequentes', 'pagina-faq', 40, $p(
        '<h3>O cadastro é gratuito?</h3>',
        '<p>Sim. Criar a conta e publicar o primeiro anúncio não tem custo. Planos pagos oferecem mais visibilidade.</p>',
        '<h3>Como os anúncios são verificados?</h3>',
        '<p>Conferimos o CNPJ ou CPF do anunciante, os dados de contato e a coerência das informações antes da publicação.</p>',
        '<h3>O Banco de Negócios participa das negociações?</h3>',
        '<p>Não. Somos uma vitrine: as negociações acontecem diretamente entre as partes. Recomendamos sempre o apoio de um contador ou advogado.</p>',
        '<h3>Posso publicar um edital da minha instituição?</h3>',
        '<p>Sim. Instituições públicas e privadas podem divulgar chamadas gratuitamente na categoria Editais.</p>',
        '<h3>Como removo meu anúncio?</h3>',
        '<p>Acesse sua conta, abra o anúncio e escolha “Desativar”. Ele deixa de aparecer no site imediatamente.</p>')],
    'contato' => ['Contato', 'pagina-contato', 50, $p(
        '<p>Fale com a equipe do Banco de Negócios. Respondemos em até um dia útil.</p>',
        '<h2>Canais de atendimento</h2>',
        '<ul><li><strong>Atendimento geral:</strong> <a href="mailto:contato@bancodenegocios.com.br">contato@bancodenegocios.com.br</a></li><li><strong>Comercial e planos:</strong> <a href="mailto:comercial@bancodenegocios.com.br">comercial@bancodenegocios.com.br</a></li><li><strong>Imprensa:</strong> <a href="mailto:imprensa@bancodenegocios.com.br">imprensa@bancodenegocios.com.br</a></li></ul>',
        '<h2>Endereço</h2>',
        '<p>Av. Exemplo, 1000 — Sala 1201<br>Aldeota, Fortaleza - CE</p>',
        '<h2>Horário</h2>',
        '<table><tbody><tr><td>Segunda a sexta</td><td>8h às 18h</td></tr><tr><td>Sábado</td><td>8h às 12h</td></tr></tbody></table>')],
    'termos-de-uso' => ['Termos de uso', 'pagina-legal', 60, $p(
        '<p>Ao utilizar o Banco de Negócios, você concorda com os termos abaixo. Leia com atenção.</p>',
        '<h2>1. Objeto</h2>',
        '<p>A plataforma oferece um espaço para divulgação de oportunidades de negócio. O Banco de Negócios não é parte nas negociações realizadas entre usuários.</p>',
        '<h2>2. Cadastro</h2>',
        '<p>O usuário é responsável pela veracidade das informações fornecidas e pela guarda de sua senha.</p>',
        '<h2>3. Conteúdo dos anúncios</h2>',
        '<p>É proibido publicar conteúdo falso, ilegal, ofensivo ou que viole direitos de terceiros. Anúncios em desacordo podem ser removidos sem aviso prévio.</p>',
        '<h2>4. Responsabilidades</h2>',
        '<p>Recomendamos que toda negociação seja acompanhada por profissionais habilitados. A plataforma não garante resultados financeiros.</p>',
        '<h2>5. Alterações</h2>',
        '<p>Estes termos podem ser atualizados. A versão vigente estará sempre disponível nesta página.</p>')],
    'politica-de-privacidade' => ['Política de privacidade', 'pagina-legal', 70, $p(
        '<p>Esta política explica como o Banco de Negócios coleta, utiliza e protege seus dados pessoais, em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018).</p>',
        '<h2>Dados que coletamos</h2>',
        '<ul><li>Dados de cadastro: nome, e-mail, telefone e dados da empresa;</li><li>Dados de navegação: páginas visitadas e preferências de cookies;</li><li>Conteúdo publicado: anúncios, imagens e mensagens.</li></ul>',
        '<h2>Como usamos</h2>',
        '<p>Para operar a plataforma, verificar anúncios, enviar comunicações solicitadas e melhorar nossos serviços. Não vendemos dados pessoais.</p>',
        '<h2>Seus direitos</h2>',
        '<p>Você pode solicitar acesso, correção ou exclusão dos seus dados pelo e-mail <a href="mailto:privacidade@bancodenegocios.com.br">privacidade@bancodenegocios.com.br</a>.</p>',
        '<h2>Cookies</h2>',
        '<p>Utilizamos cookies necessários ao funcionamento do site e, com seu consentimento, cookies de estatística e marketing. Você pode alterar suas preferências a qualquer momento.</p>')],
    'direitos-autorais' => ['Direitos autorais', 'pagina-legal', 80, $p(
        '<p>Todo o conteúdo institucional do Banco de Negócios — textos, marca, logotipo e elementos visuais — é protegido pela legislação de direitos autorais.</p>',
        '<h2>Conteúdo dos anunciantes</h2>',
        '<p>Textos e imagens dos anúncios pertencem aos respectivos anunciantes, que declaram possuir os direitos necessários para sua publicação.</p>',
        '<h2>Notificações</h2>',
        '<p>Se você acredita que algum conteúdo viola seus direitos, escreva para <a href="mailto:contato@bancodenegocios.com.br">contato@bancodenegocios.com.br</a> com a identificação do material.</p>')],
];

$banners = [
    ['Conectamos negócios a novas oportunidades.', 'Investimentos, franquias, parcerias e editais reunidos em uma vitrine feita para empreendedores do Nordeste.', 'banner-1', 'Cadastrar meu negócio', 'cadastro.php'],
    ['Encontre o investidor certo para a sua empresa.', 'Startups e pequenas empresas com projetos validados encontram aqui investidores-anjo, gestoras e parceiros estratégicos.', 'banner-2', 'Ver investimentos', 'cat:investimentos'],
    ['Editais e chamadas públicas em um só lugar.', 'Acompanhe programas de fomento, aceleração e compras de grandes empresas, com prazos sempre atualizados.', 'banner-3', 'Ver editais', 'cat:editais'],
];

$config = [
    'site_logo' => $IMG . 'logo.png',
    'site_logo_compacto' => $IMG . 'logo-compacto.png',
    'site_logo_rodape' => $IMG . 'logo-claro.png',
    'site_favicon' => $IMG . 'favicon.png',
    'site_tagline' => 'Conectando oportunidades',
    'topbar_text' => 'Investimentos, franquias, parcerias e editais em um só lugar.',
    'footer_slogan' => 'A vitrine de oportunidades que conecta empreendedores, investidores e instituições do Nordeste.',
    'footer_address' => 'Aldeota, Fortaleza - CE',
    'footer_links' => "Sobre nós|pagina.php?slug=sobre-nos\nComo funciona|pagina.php?slug=como-funciona\nAnuncie conosco|pagina.php?slug=anuncie-conosco\nPerguntas frequentes|pagina.php?slug=perguntas-frequentes\nContato|pagina.php?slug=contato\nTermos de uso|pagina.php?slug=termos-de-uso\nPolítica de privacidade|pagina.php?slug=politica-de-privacidade",
    'footer_bottom_text' => 'Conteúdo de demonstração — empresas, valores e notícias fictícios.',
];

$menu = [
    // url => [título, ordem]
    'pagina.php?slug=sobre-nos' => ['Sobre nós', 10],
    'categoria.php?todas=1' => ['Categorias', 20],
    'noticias.php' => ['Notícias', 30],
    'pagina.php?slug=como-funciona' => ['Como funciona', 40],
    'pagina.php?slug=contato' => ['Contato', 50],
];

$buscas = ['franquias' => 300, 'investimento' => 280, 'editais' => 260, 'startups' => 240, 'ponto comercial' => 220];

/* ---------------------------------------------------------------- helpers */

$one = fn(string $sql, array $a = []) => db_one($pdo, $sql, $a);
$run = function (string $sql, array $a = []) use ($pdo): int { $s = $pdo->prepare($sql); $s->execute($a); return $s->rowCount(); };
$backupKey = 'demo_conteudo_backup';
$backup = json_decode(setting($pdo, $backupKey, ''), true) ?: null;

/* ---------------------------------------------------------------- remover */

if ($remover) {
    if (!$backup) throw new RuntimeException("Nenhuma instalação de demonstração registrada.");
    $pdo->beginTransaction();
    foreach ($backup['config'] as $k => $v) save_setting($pdo, $k, (string)$v);
    foreach ($backup['paginas'] as $slug => $row) {
        if ($row === null) $run('DELETE FROM paginas WHERE slug=?', [$slug]);
        else $run('UPDATE paginas SET titulo=?,conteudo=?,imagem=?,ordem=? WHERE slug=?', [$row['titulo'], $row['conteudo'], $row['imagem'], $row['ordem'], $slug]);
    }
    foreach ($backup['categorias'] as $slug => $row) {
        if ($row === null) $run('DELETE FROM categorias WHERE slug=?', [$slug]);
        else $run('UPDATE categorias SET nome=?,icone=?,destaque=? WHERE slug=?', [$row['nome'], $row['icone'], $row['destaque'], $slug]);
    }
    $ids = array_map('intval', array_column(db_rows($pdo, 'SELECT id FROM anuncios WHERE slug IN (' . implode(',', array_fill(0, count($anuncios), '?')) . ')', array_keys($anuncios)), 'id'));
    if ($ids) {
        $in = implode(',', $ids);
        $pdo->exec("DELETE FROM blog_posts WHERE anuncio_id IN ($in)");
        $pdo->exec("DELETE FROM anuncio_destaques WHERE anuncio_id IN ($in)");
        $pdo->exec("DELETE FROM anuncios WHERE id IN ($in)");
    }
    foreach ($backup['anuncios_desativados'] as $id) $run("UPDATE anuncios SET status='ativo' WHERE id=?", [$id]);
    $run('DELETE FROM noticias WHERE slug IN (' . implode(',', array_fill(0, count($noticias), '?')) . ')', array_keys($noticias));
    foreach ($backup['noticias'] as $id => $img) $run('UPDATE noticias SET imagem=? WHERE id=?', [$img, $id]);
    $run("DELETE FROM banners WHERE imagem_fundo LIKE ?", [$IMG . '%']);
    $pdo->exec('DELETE FROM menu_itens');
    foreach ($backup['menu'] as $m) $run('INSERT INTO menu_itens (id,titulo,url,parent_id,ordem,status) VALUES (?,?,?,?,?,?)', [$m['id'], $m['titulo'], $m['url'], $m['parent_id'], $m['ordem'], $m['status']]);
    if (!empty($backup['promo'])) $run('UPDATE home_promocao SET imagem=?,titulo=?,texto=?,texto_botao=? WHERE id=1', [$backup['promo']['imagem'], $backup['promo']['titulo'], $backup['promo']['texto'], $backup['promo']['texto_botao']]);
    $run('DELETE FROM buscas_populares WHERE termo IN (' . implode(',', array_fill(0, count($buscas), '?')) . ')', array_keys($buscas));
    $run('DELETE FROM configuracoes WHERE chave=?', [$backupKey]);
    $pdo->commit();
    return "Conteúdo de demonstração removido e configurações anteriores restauradas.";
}

/* ---------------------------------------------------------------- instalar */

$pdo->beginTransaction();

// Guarda o estado anterior apenas na primeira instalação
if (!$backup) {
    $backup = ['config' => [], 'paginas' => [], 'categorias' => [], 'anuncios_desativados' => [], 'noticias' => [], 'menu' => db_rows($pdo, 'SELECT * FROM menu_itens')];
    foreach (array_keys($config) as $k) $backup['config'][$k] = setting($pdo, $k, '');
    foreach (array_keys($paginas) as $slug) $backup['paginas'][$slug] = $one('SELECT titulo,conteudo,imagem,ordem FROM paginas WHERE slug=?', [$slug]);
    foreach (array_merge(array_keys($categorias), array_keys($categoriasSecundarias)) as $slug) $backup['categorias'][$slug] = $one('SELECT nome,icone,destaque FROM categorias WHERE slug=?', [$slug]);
    $backup['promo'] = $one('SELECT imagem,titulo,texto,texto_botao FROM home_promocao WHERE id=1');
    $placeholders = implode(',', array_fill(0, count($anuncios), '?'));
    $backup['anuncios_desativados'] = array_map('intval', array_column(db_rows($pdo, "SELECT id FROM anuncios WHERE status='ativo' AND (slug IS NULL OR slug NOT IN ($placeholders))", array_keys($anuncios)), 'id'));
    foreach (db_rows($pdo, 'SELECT id,imagem FROM noticias') as $n) $backup['noticias'][$n['id']] = $n['imagem'];
    save_setting($pdo, $backupKey, json_encode($backup, JSON_UNESCAPED_UNICODE));
}

// Configurações acrescentadas em versões posteriores deste script também entram no registro de restauração
$novas = array_diff(array_keys($config), array_keys($backup['config']));
if ($novas) {
    foreach ($novas as $k) $backup['config'][$k] = setting($pdo, $k, '');
    save_setting($pdo, $backupKey, json_encode($backup, JSON_UNESCAPED_UNICODE));
}

// Configurações e identidade visual
foreach ($config as $k => $v) save_setting($pdo, $k, $v);

// Categorias
$catId = [];
foreach ($categorias as $slug => [$nome, $icone, $dest]) {
    $run('INSERT INTO categorias (nome,icone,slug,destaque) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE nome=VALUES(nome),icone=VALUES(icone),destaque=VALUES(destaque)', [$nome, $icone, $slug, $dest]);
    $catId[$slug] = (int)$one('SELECT id FROM categorias WHERE slug=?', [$slug])['id'];
}
foreach ($categoriasSecundarias as $slug => $icone) $run('UPDATE categorias SET destaque=0, icone=? WHERE slug=?', [$icone, $slug]);

// Anúncios de teste existentes saem do ar (são reativados com --remover)
foreach ($backup['anuncios_desativados'] as $id) $run("UPDATE anuncios SET status='inativo' WHERE id=?", [$id]);

// Anúncios
$adminId = (int)($one('SELECT id FROM usuarios ORDER BY id LIMIT 1')['id'] ?? 0) ?: null;
$adId = [];
foreach ($anuncios as $slug => [$titulo, $cat, $tipo, $local, $nota, $img, $desc]) {
    $seoDesc = mb_strimwidth(preg_replace('/\s+/', ' ', $desc), 0, 190, '…');
    $run('INSERT INTO anuncios (usuario_id,categoria_id,titulo,descricao,tipo,imagem_destaque,logo,localizacao,avaliacao,status,slug,seo_descricao)
          VALUES (?,?,?,?,?,?,?,?,?,\'ativo\',?,?)
          ON DUPLICATE KEY UPDATE categoria_id=VALUES(categoria_id),titulo=VALUES(titulo),descricao=VALUES(descricao),tipo=VALUES(tipo),imagem_destaque=VALUES(imagem_destaque),
          logo=VALUES(logo),localizacao=VALUES(localizacao),avaliacao=VALUES(avaliacao),status=\'ativo\',seo_descricao=VALUES(seo_descricao)',
        [$adminId, $catId[$cat], $titulo, $desc, $tipo, $IMG . "capa-$img.jpg", $IMG . "logo-$img.jpg", $local, $nota, $slug, $seoDesc]);
    $adId[$slug] = (int)$one('SELECT id FROM anuncios WHERE slug=?', [$slug])['id'];
}
$pdo->exec('DELETE FROM anuncio_destaques WHERE anuncio_id IN (' . implode(',', $adId) . ')');
foreach ($destaques as $i => $slug) $run('INSERT INTO anuncio_destaques (anuncio_id,ordem,ativo) VALUES (?,?,1)', [$adId[$slug], $i + 1]);
foreach ($posts as $slug => $list) {
    $run('DELETE FROM blog_posts WHERE anuncio_id=?', [$adId[$slug]]);
    foreach ($list as $i => [$t, $c]) $run('INSERT INTO blog_posts (anuncio_id,titulo,conteudo,status,criado_em) VALUES (?,?,?,1,NOW() - INTERVAL ? DAY)', [$adId[$slug], $t, $c, 3 + $i * 9]);
}

// Notícias
foreach ($noticias as $slug => [$titulo, $resumo, $img, $autor, $dias, $dest, $html]) {
    $run('INSERT INTO noticias (titulo,slug,resumo,conteudo,imagem,autor,destaque,status,estado,publicado_em,seo_descricao)
          VALUES (?,?,?,?,?,?,?,1,\'publicado\',NOW() - INTERVAL ? DAY,?)
          ON DUPLICATE KEY UPDATE titulo=VALUES(titulo),resumo=VALUES(resumo),conteudo=VALUES(conteudo),imagem=VALUES(imagem),autor=VALUES(autor),destaque=VALUES(destaque),
          status=1,estado=\'publicado\',publicado_em=VALUES(publicado_em),seo_descricao=VALUES(seo_descricao)',
        [$titulo, $slug, $resumo, $html, $IMG . "$img.jpg", $autor, $dest, $dias, mb_strimwidth($resumo, 0, 190, '…')]);
}
// Notícia de boas-vindas já existente: ganha imagem
$run("UPDATE noticias SET imagem=?, destaque=0 WHERE slug='bem-vindo-ao-novo-banco-de-negocios' AND (imagem IS NULL OR imagem='')", [$IMG . 'noticia-boasvindas.jpg']);

// Páginas
foreach ($paginas as $slug => [$titulo, $img, $ordem, $html]) {
    $run('INSERT INTO paginas (titulo,slug,conteudo,imagem,status,ordem,estado) VALUES (?,?,?,?,1,?,\'publicado\')
          ON DUPLICATE KEY UPDATE titulo=VALUES(titulo),conteudo=VALUES(conteudo),imagem=VALUES(imagem),status=1,ordem=VALUES(ordem),estado=\'publicado\'',
        [$titulo, $slug, $html, $IMG . "$img.jpg", $ordem]);
}

// Banners do slider
$run('DELETE FROM banners WHERE imagem_fundo LIKE ?', [$IMG . '%']);
foreach ($banners as $i => [$t, $sub, $img, $btn, $link]) {
    if (str_starts_with($link, 'cat:')) $link = 'categoria.php?categoria=' . $catId[substr($link, 4)];
    $run('INSERT INTO banners (titulo,subtitulo,imagem_fundo,texto_botao,link_botao,status,duracao_segundos,efeito,ordem) VALUES (?,?,?,?,?,1,6,\'fade\',?)',
        [$t, $sub, $IMG . "$img.jpg", $btn, $link, $i + 1]);
}

// Menu principal
$pdo->exec('DELETE FROM menu_itens');
foreach ($menu as $url => [$t, $o]) $run('INSERT INTO menu_itens (titulo,url,ordem,status) VALUES (?,?,?,1)', [$t, $url, $o]);

// Área promocional da home
$run('UPDATE home_promocao SET imagem=?, titulo=?, texto=?, texto_botao=? WHERE id=1', [$IMG . 'promo.jpg', 'Amplie suas oportunidades!', 'Cadastre seu negócio e seja encontrado por investidores, parceiros e clientes de toda a região.', 'Criar conta grátis']);

// Termos mais buscados
foreach ($buscas as $termo => $n) {
    $row = $one('SELECT id FROM buscas_populares WHERE termo=?', [$termo]);
    $row ? $run('UPDATE buscas_populares SET contagem=? WHERE id=?', [$n, $row['id']]) : $run('INSERT INTO buscas_populares (termo,contagem) VALUES (?,?)', [$termo, $n]);
}

$pdo->commit();
return sprintf("Demonstração instalada: %d categorias, %d anúncios, %d notícias, %d páginas, %d banners.", count($categorias), count($anuncios), count($noticias), count($paginas), count($banners));
}
