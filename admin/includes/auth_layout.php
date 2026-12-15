<?php
/* Layout das telas de acesso (login e recuperação de senha): duas colunas —
   painel da marca à esquerda e formulário à direita (no celular, só o formulário). */

function auth_layout_open(string $title): void
{
    global $pdo;
    $site = setting($pdo, 'site_name', 'CMS');
    $logo = setting($pdo, 'site_logo', '');
    $tagline = setting($pdo, 'site_tagline', '');
    $fav = setting($pdo, 'site_favicon', '');
    $initial = mb_strtoupper(mb_substr($site, 0, 1));
    $logoLight = setting($pdo, 'site_logo_rodape', '');
    $brand = $logo
        ? '<img src="../' . e($logo) . '" alt="' . e($site) . '">'
        : '<span class="auth-mark" aria-hidden="true">' . e($initial) . '</span><strong>' . e($site) . '</strong>';
    // Coluna escura: versão clara do logo, quando cadastrada (sem a caixa branca)
    $brandAside = $logoLight ? '<img class="is-light" src="../' . e($logoLight) . '" alt="' . e($site) . '">' : $brand;
    ?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> | <?= e($site) ?></title>
<?php if ($fav): ?><link rel="icon" href="../<?= e($fav) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css', '../')) ?>">
<style><?= admin_tokens_css() ?></style>
</head>
<body>
<div class="auth-page">
  <aside class="auth-aside">
    <a href="../index.php" class="auth-logo"><?= $brandAside ?></a>
    <div class="auth-pitch">
      <h2>Painel de gestão</h2>
      <p><?= e($tagline !== '' ? $tagline : 'Gerencie anúncios, notícias, páginas e a aparência do site em um só lugar.') ?></p>
    </div>
    <small>© <?= date('Y') ?> <?= e($site) ?></small>
  </aside>
  <main class="auth-main">
    <div class="auth-card">
      <a href="../index.php" class="auth-logo-mobile"><?= $brand ?></a>
<?php
}

function auth_layout_close(): void
{
    ?>
    </div>
  </main>
</div>
</body>
</html>
<?php
}
