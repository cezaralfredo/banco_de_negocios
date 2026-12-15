<?php
declare(strict_types=1);

/* ==========================================================================
   Temas e layout
   Cada tema fica em themes/<slug>/ com:
   - theme.json: nome, descrição, prévia e valores padrão das variáveis
   - theme.css : estilos próprios (opcional) usando as variáveis CSS
   As variáveis (cores, tipografia, cantos, botões, largura) são centralizadas
   e podem ser personalizadas por cliente em Admin › Temas e layout.
   ========================================================================== */

/** Definição das variáveis editáveis (comuns a todos os temas). */
function theme_var_schema(): array
{
    return [
        'cor_primaria' => ['Cor principal', 'color', '--wine'],
        'cor_primaria_escura' => ['Cor principal escura (barra superior)', 'color', '--wine-dark'],
        'cor_destaque' => ['Cor de destaque', 'color', '--pink'],
        'cor_titulos' => ['Cor dos títulos', 'color', '--navy'],
        'cor_texto' => ['Cor do texto', 'color', '--ink'],
        'cor_fundo' => ['Fundo da página', 'color', '--page-bg'],
        'cor_superficie' => ['Fundo de cards e caixas', 'color', '--surface'],
        'cor_rodape' => ['Fundo do rodapé', 'color', '--footer-bg'],
        'hero_inicio' => ['Banner: cor inicial do degradê', 'color', '--hero-from'],
        'hero_fim' => ['Banner: cor final do degradê', 'color', '--hero-to'],
        'fonte_texto' => ['Fonte do texto', 'font', '--site-font'],
        'fonte_titulos' => ['Fonte dos títulos', 'font', '--heading-font'],
        'raio' => ['Arredondamento de cards (px)', 'range', '--radius'],
        'botoes' => ['Estilo dos botões', 'select', '--btn-radius'],
        'largura' => ['Largura do conteúdo', 'select', '--container'],
    ];
}

function theme_fonts(): array
{
    return ['Hanken Grotesk', 'DM Sans', 'Inter', 'Plus Jakarta Sans', 'Poppins', 'Nunito', 'Montserrat', 'Lato', 'Merriweather', 'Playfair Display', 'Lora', 'Roboto', 'Arial'];
}

function themes_available(): array
{
    static $list = null;
    if ($list !== null) return $list;
    $list = [];
    foreach (glob(BN_ROOT . '/themes/*/theme.json') ?: [] as $f) {
        $j = json_decode((string)file_get_contents($f), true);
        if (!is_array($j)) continue;
        $slug = basename(dirname($f));
        $list[$slug] = $j + ['slug' => $slug, 'nome' => $slug, 'descricao' => '', 'variaveis' => []];
    }
    uasort($list, fn($a, $b) => ($a['ordem'] ?? 99) <=> ($b['ordem'] ?? 99));
    return $list;
}

function active_theme(): string
{
    global $pdo;
    $t = setting($pdo, 'tema', 'classico');
    if (!empty($_GET['preview_tema']) && function_exists('can') && can('gerenciar:temas')) $t = (string)$_GET['preview_tema'];
    return isset(themes_available()[$t]) ? $t : (array_key_first(themes_available()) ?? 'classico');
}

/** Variáveis do tema ativo: padrão do tema + personalizações do cliente. */
function theme_vars(?string $slug = null): array
{
    global $pdo;
    $slug = $slug ?? active_theme();
    $defaults = (array)(themes_available()[$slug]['variaveis'] ?? []);
    $custom = json_decode(setting($pdo, 'tema_vars_' . $slug, '{}'), true) ?: [];
    return array_merge($defaults, array_intersect_key($custom, theme_var_schema()));
}

function theme_var(string $key, string $default = ''): string
{
    return (string)(theme_vars()[$key] ?? $default);
}

/** CSS com as variáveis centralizadas (impresso no <head>). */
function theme_css_vars(): string
{
    $v = theme_vars();
    $css = [];
    foreach (theme_var_schema() as $key => [$label, $type, $cssVar]) {
        if (!isset($v[$key]) || $v[$key] === '') continue;
        $val = (string)$v[$key];
        if ($type === 'color' && !preg_match('/^#[0-9a-f]{3,8}$/i', $val)) continue;
        if ($type === 'font') $val = "'" . str_replace("'", '', $val) . "', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif";
        if ($key === 'raio') $val = (int)$val . 'px';
        if ($key === 'botoes') $val = ['pilula' => '999px', 'arredondado' => '10px', 'reto' => '3px'][$val] ?? '999px';
        if ($key === 'largura') $val = ['larga' => '1180px', 'compacta' => '1040px', 'extra' => '1320px'][$val] ?? '1180px';
        $css[] = $cssVar . ':' . $val;
    }
    // Botão principal com texto sempre legível (WCAG AA ≥ 4.5:1), qualquer que seja a cor do tema
    $t = admin_color_tokens();
    $css[] = '--btn-primary-bg:' . $t['primary'];
    $css[] = '--btn-primary-color:' . $t['contrast'];
    $css[] = '--btn-primary-hover:' . $t['hover'];
    return ':root{' . implode(';', $css) . '}';
}

/** Link do Google Fonts com as fontes usadas pelo tema. */
function theme_fonts_link(): string
{
    $v = theme_vars();
    $fonts = array_unique(array_filter([$v['fonte_texto'] ?? 'Inter', $v['fonte_titulos'] ?? 'Poppins']));
    $fam = [];
    foreach ($fonts as $f) {
        if ($f === 'Arial') continue;
        // pesos disponíveis em cada fonte (pedir um peso inexistente faz o Google Fonts recusar a folha inteira)
        $w = ['Lato' => '400;700', 'Playfair Display' => '400;500;600;700', 'Lora' => '400;500;600;700', 'Merriweather' => '400;700'][$f] ?? '400;500;600;700';
        $fam[] = 'family=' . str_replace(' ', '+', $f) . ':wght@' . $w;
    }
    return $fam ? 'https://fonts.googleapis.com/css2?' . implode('&', $fam) . '&display=swap' : '';
}

/** Importa as cores antigas de Admin › Aparência para o tema clássico (uma vez). */
function theme_migrate_legacy(PDO $pdo): void
{
    if (setting($pdo, 'tema_vars_classico', '') !== '') return;
    $map = ['theme_primary' => 'cor_primaria', 'theme_dark' => 'cor_primaria_escura', 'theme_accent' => 'cor_destaque', 'theme_font' => 'fonte_texto'];
    $vars = [];
    foreach ($map as $old => $new) if (($val = setting($pdo, $old, '')) !== '') $vars[$new] = $val;
    if (setting($pdo, 'theme_layout', '') === 'boxed') $vars['largura'] = 'compacta';
    if ($vars) save_setting($pdo, 'tema_vars_classico', json_encode($vars));
}

/* ==========================================================================
   Cores acessíveis (WCAG 2.1) — usadas para garantir texto legível sobre a
   cor principal do tema, que é personalizável e pode ser clara ou escura.
   ========================================================================== */

/** Normaliza "#abc" / "#aabbcc" (sem alfa). Retorna null se inválida. */
function color_normalize(string $hex): ?string
{
    $hex = ltrim(trim($hex), '#');
    if (preg_match('/^[0-9a-f]{3}$/i', $hex)) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    if (preg_match('/^([0-9a-f]{6})([0-9a-f]{2})?$/i', $hex, $m)) return '#' . strtolower($m[1]);
    return null;
}

function color_rgb(string $hex): array
{
    $hex = ltrim(color_normalize($hex) ?? '#000000', '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

/** Luminância relativa (WCAG). */
function color_luminance(string $hex): float
{
    $c = array_map(function ($v) {
        $v /= 255;
        return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, color_rgb($hex));
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}

/** Relação de contraste entre duas cores (1 a 21). */
function color_contrast(string $a, string $b): float
{
    [$l1, $l2] = [color_luminance($a), color_luminance($b)];
    return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
}

/** Mistura $a com $b; $weight é a proporção de $a (0 a 1). */
function color_mix_hex(string $a, string $b, float $weight): string
{
    [$ra, $ga, $ba] = color_rgb($a);
    [$rb, $gb, $bb] = color_rgb($b);
    $mix = fn($x, $y) => str_pad(dechex((int)round($x * $weight + $y * (1 - $weight))), 2, '0', STR_PAD_LEFT);
    return '#' . $mix($ra, $rb) . $mix($ga, $gb) . $mix($ba, $bb);
}

/** Escurece (ou clareia) $color até atingir $min de contraste contra $bg. */
function color_ensure_contrast(string $color, string $bg, float $min = 4.5): string
{
    $toward = color_luminance($bg) > 0.5 ? '#000000' : '#ffffff';
    for ($i = 0; $i < 20 && color_contrast($color, $bg) < $min; $i++) $color = color_mix_hex($color, $toward, 0.9);
    return $color;
}

/**
 * Tokens de cor do painel derivados da cor principal do tema:
 * cor de texto sobre o primário (branco sempre que possível, senão escuro — sempre ≥ 4.5:1),
 * estados hover/active que mantêm o contraste e uma versão do primário legível como texto sobre fundo claro.
 */
function admin_color_tokens(): array
{
    $primary = color_normalize(theme_var('cor_primaria', '#9f1549')) ?? '#9f1549';
    $light = '#ffffff';
    $dark = '#0f172a'; // surface-900
    // Prefere texto branco (padrão de marca): se o primário estiver perto de 4.5:1, é escurecido o necessário.
    $onLight = color_contrast($light, $primary) >= 3.0;
    $contrast = $onLight ? $light : $dark;
    // Texto claro → estados escurecem (contraste sobe); texto escuro → estados clareiam.
    $toward = $onLight ? '#000000' : '#ffffff';
    $primary = color_ensure_contrast($primary, $contrast, 4.5);
    return [
        'primary' => $primary,
        'contrast' => $contrast,
        'hover' => color_mix_hex($primary, $toward, 0.86),
        'active' => color_mix_hex($primary, $toward, 0.74),
        // Primário usado como cor de texto/link sobre surface-0 e surface-50
        'text' => color_ensure_contrast($primary, '#f8fafc', 4.5),
    ];
}

/** CSS com os tokens primitivos da cor principal (impresso no <head> do painel e do login). */
function admin_tokens_css(): string
{
    $t = admin_color_tokens();
    return ':root{--p-primary-500:' . $t['primary'] . ';--p-primary-contrast-color:' . $t['contrast']
        . ';--p-primary-hover-color:' . $t['hover'] . ';--p-primary-active-color:' . $t['active']
        . ';--p-primary-text-color:' . $t['text'] . '}';
}
