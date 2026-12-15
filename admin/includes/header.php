<?php
require_once __DIR__ . '/init.php';
$siteNameAdmin = setting($pdo, 'site_name', 'CMS');
$adminLogo = setting($pdo, 'site_logo', '');
$help = $admin_help ?? preg_replace('/\.php$/', '', $current_admin);
$flashes = flash_take();
$currentSection = null;
foreach ($adminNav as $section => $links) if (isset($links[$navKey])) $currentSection = $section;
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($admin_title ?? 'Painel') ?> | <?= e($siteNameAdmin) ?></title>
<?php if ($fav = setting($pdo, 'site_favicon', '')): ?><link rel="icon" href="../<?= e($fav) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css', '../')) ?>">
<style><?= admin_tokens_css() ?></style>
<?php do_action('admin_head'); ?>
</head>
<body data-csrf="<?= e(csrf_token()) ?>">
<a class="visually-hidden-focusable admin-skip" href="#admin-main">Pular para o conteúdo</a>
<div class="admin-shell">
  <aside class="admin-side" id="adminSide" aria-label="Menu do painel">
    <a href="dashboard.php" class="side-brand">
      <?php if ($adminLogo): ?><img src="../<?= e($adminLogo) ?>" alt="<?= e($siteNameAdmin) ?>" class="admin-logo">
      <?php else: ?><span class="side-brand-mark" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($siteNameAdmin, 0, 1))) ?></span><strong><?= e($siteNameAdmin) ?></strong><?php endif; ?>
      <small><?= !is_primary_tenant() && ($tenantName = BN_TENANT_DATA['nome'] ?? BN_TENANT) !== $siteNameAdmin ? 'Cliente: ' . e($tenantName) : 'Painel administrativo' ?></small>
    </a>
    <nav class="side-nav" aria-label="Navegação principal">
    <?php foreach ($adminNav as $section => $links):
        $visible = array_filter($links, fn($l) => can($l[2]));
        if (!$visible) continue;
        $sid = 'nav-' . slugify($section); ?>
      <div class="side-section">
        <p class="side-label" id="<?= e($sid) ?>"><?= e($section) ?></p>
        <ul class="side-list" aria-labelledby="<?= e($sid) ?>">
          <?php foreach ($visible as $file => [$icon, $label, $perm]): $active = $navKey === $file; ?>
          <li><a class="side-link<?= $active ? ' active' : '' ?>" href="<?= e($file) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= svg_icon(svg_icon_exists((string)$icon) ? (string)$icon : 'plugins', 'side-ico') ?><span><?= e($label) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
    </nav>
    <nav class="side-footer" aria-label="Sessão">
      <a class="side-link" href="../index.php" target="_blank" rel="noopener"><?= svg_icon('externo', 'side-ico') ?><span>Ver site</span></a>
      <a class="side-link" href="index.php?logout=1&amp;token=<?= e(csrf_token()) ?>"><?= svg_icon('sair', 'side-ico') ?><span>Sair</span></a>
    </nav>
  </aside>
  <div class="admin-backdrop" data-admin-close></div>
  <div class="admin-main">
    <header class="admin-top">
      <button class="admin-menu-btn" type="button" data-admin-toggle aria-controls="adminSide" aria-expanded="false" aria-label="Abrir menu"><?= svg_icon('menu', 'top-ico') ?></button>
      <span class="admin-top-title"><?php if ($currentSection): ?><span class="admin-top-section"><?= e($currentSection) ?></span><span class="admin-top-sep" aria-hidden="true">/</span><?php endif; ?><?= e($admin_title ?? 'Painel') ?></span>
      <span class="admin-top-right">
        <a class="admin-help-link" href="ajuda.php#<?= e($help) ?>" title="Ajuda sobre esta tela"><?= svg_icon('ajuda', 'top-ico') ?><span>Ajuda</span></a>
        <a class="admin-user" href="minha_conta.php" title="Minha conta">
          <span class="admin-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)($me['nome'] ?? 'A'), 0, 1))) ?></span>
          <span class="admin-user-text"><?= e($me['nome'] ?? 'Admin') ?><small><?= e($me['papel_nome'] ?? '') ?></small></span>
        </a>
      </span>
    </header>
    <?php if (maintenance_active() || setting($pdo, 'manutencao_ativa', '0') === '1'): ?>
      <div class="admin-alert-bar" role="status"><strong>Modo de manutenção <?= maintenance_active() ? 'ativo' : 'agendado' ?>.</strong> Visitantes <?= maintenance_active() ? 'estão vendo' : 'verão' ?> a página de manutenção. <?php if (can('gerenciar:manutencao')): ?><a href="manutencao.php">Gerenciar</a><?php endif; ?></div>
    <?php endif; ?>
    <div class="admin-flash-area" id="admin-main" tabindex="-1">
      <?php foreach ($flashes as $f): ?>
        <div class="notice <?= $f['type'] === 'error' ? 'error' : 'success' ?> flash" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
          <?= e($f['msg']) ?>
          <?php if (!empty($f['undo'])): ?> <a class="undo-link" href="<?= e($f['undo']) ?>">↶ Desfazer</a><?php endif; ?>
          <button type="button" class="flash-close" aria-label="Fechar" onclick="this.parentElement.remove()">×</button>
        </div>
      <?php endforeach; ?>
    </div>
<?php if ($forbidden): ?>
    <main class="admin-content">
      <div class="forbidden-box">
        <div class="forbidden-icon" aria-hidden="true"><?= svg_icon('cadeado', 'forbidden-ico') ?></div>
        <h1>Acesso restrito</h1>
        <p>Seu papel (<strong><?= e($me['papel_nome'] ?? 'sem papel') ?></strong>) não tem a permissão necessária para esta tela: <code><?= e($admin_perm) ?></code> — <?= e(perm_label($admin_perm)) ?>.</p>
        <p class="muted">Se precisar desse acesso, peça a um administrador para ajustar seu papel em Usuários e acesso › Papéis e permissões.</p>
        <a class="btn btn-primary" href="dashboard.php">Voltar ao dashboard</a>
      </div>
    </main>
<?php include __DIR__ . '/footer.php'; exit; endif; ?>
