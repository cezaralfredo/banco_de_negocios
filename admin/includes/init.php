<?php
/* Inicialização do painel (sem saída HTML): login, menu e permissão da página.
   Páginas que processam formulários incluem este arquivo ANTES da lógica e o
   header.php depois, permitindo redirecionar com mensagens (padrão PRG). */
require_once __DIR__ . '/../../config/database.php';
require_admin();
$current_admin = basename($_SERVER['PHP_SELF']);
$me = current_user();

/* Menu do painel: arquivo => [ícone SVG (svg_icon), rótulo, permissão necessária para ver a página] */
// Agrupado por função. As chaves 'Conteúdo', 'Aparência' e 'Sistema' são mantidas para plugins que usam o filtro admin_menu.
$adminNav = [
    'Visão geral' => [
        'dashboard.php' => ['dashboard', 'Dashboard', 'acessar:painel'],
    ],
    'Conteúdo' => [
        'gerenciar_anuncios.php' => ['megafone', 'Anúncios', 'ler:anuncios'],
        'gerenciar_categorias.php' => ['tag', 'Categorias', 'ler:categorias'],
        'gerenciar_noticias.php' => ['jornal', 'Notícias', 'ler:noticias'],
        'configuracoes.php' => ['conteudo', 'Páginas', 'ler:paginas'],
        'midia.php' => ['imagem', 'Biblioteca de mídia', 'ler:midia'],
    ],
    'Página inicial' => [
        'gerenciar_banners.php' => ['slides', 'Banners e slider', 'ler:banners'],
        'beneficios.php' => ['texto', 'Textos do banner', 'ler:banners'],
        'promocao.php' => ['presente', 'Promoção da home', 'ler:promocao'],
    ],
    'Aparência' => [
        'temas.php' => ['aparencia', 'Temas e layout', 'gerenciar:temas'],
        'menu.php' => ['menu', 'Menu principal', 'ler:menu'],
        'rodape.php' => ['rodape', 'Rodapé e redes sociais', 'ler:rodape'],
        'idiomas.php' => ['idioma', 'Idiomas e traduções', 'ler:idiomas'],
    ],
    'Usuários e acesso' => [
        'gerenciar_usuarios.php' => ['pessoas', 'Usuários', 'gerenciar:usuarios'],
        'papeis.php' => ['escudo', 'Papéis e permissões', 'gerenciar:papeis'],
        'clientes.php' => ['predio', 'Clientes', 'gerenciar:clientes'],
    ],
    'Sistema' => [
        'configuracoes_gerais.php' => ['ajustes', 'Configurações globais', 'gerenciar:configuracoes'],
        'plugins.php' => ['plugins', 'Plugins', 'gerenciar:plugins'],
        'manutencao.php' => ['ferramenta', 'Modo de manutenção', 'gerenciar:manutencao'],
        'backup.php' => ['banco', 'Backup', 'gerenciar:backup'],
        'auditoria.php' => ['lista', 'Logs de auditoria', 'ler:auditoria'],
        'lixeira.php' => ['lixeira', 'Lixeira', 'ler:lixeira'],
    ],
];
foreach (plugin_admin_pages() as $pp) $adminNav['Plugins']['plugin.php?p=' . $pp['slug']] = [$pp['icon'], $pp['title'], $pp['perm']];
$adminNav['Ajuda'] = ['ajuda.php' => ['livro', 'Guia do administrador', 'acessar:painel'], 'minha_conta.php' => ['usuario', 'Minha conta', 'acessar:painel']];
$adminNav = apply_filters('admin_menu', $adminNav);

// Permissão exigida pela página atual (definida na página com $admin_perm ou no menu acima)
$navKey = $current_admin === 'plugin.php' ? 'plugin.php?p=' . ($_GET['p'] ?? '') : $current_admin;
if (!isset($admin_perm)) {
    $admin_perm = 'acessar:painel';
    foreach ($adminNav as $links) if (isset($links[$navKey])) $admin_perm = $links[$navKey][2];
}
$forbidden = !can($admin_perm);
if ($forbidden) {
    http_response_code(403);
    audit('acesso_negado', 'pagina', null, ['pagina' => $navKey, 'permissao' => $admin_perm]);
}
if ($forbidden && empty($GLOBALS['__bn_admin_header_loading'])) {
    $GLOBALS['__bn_admin_header_loading'] = true;
    include __DIR__ . '/header.php';
    exit;
}
// Backup automático (no máximo 1x por período), executado após enviar a página
register_shutdown_function(function () {
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    try { backup_maybe_auto(); trash_expire(); } catch (Throwable $e) { error_log('[CMS] ' . $e->getMessage()); }
});
