<?php
declare(strict_types=1);

/**
 * Visual do admin: 'hidro' (novo, estilo do Hidro, claro/escuro) ou 'legado' (atual).
 *  - padrão do ambiente: ADMIN_UI no .env (hmlg = hidro; produção = legado até aprovar);
 *  - para comparar: ?ui=hidro ou ?ui=legado (fica salvo em cookie neste navegador).
 */
function aq_admin_ui(): string
{
    static $ui = null;
    if ($ui !== null) {
        return $ui;
    }
    // Com 2FA obrigatório pendente, só o visual novo tem o Perfil com a configuração do 2FA.
    require_once dirname(__DIR__) . '/lib/TwoFactor.php';
    if (TwoFactor::pendenteNaSessao()) {
        return $ui = 'hidro';
    }
    $validos = ['hidro', 'legado'];
    $pedido = isset($_GET['ui']) ? (string) $_GET['ui'] : '';
    if (in_array($pedido, $validos, true)) {
        if (! headers_sent()) {
            setcookie('aq_ui', $pedido, ['expires' => time() + 86400 * 180, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
        }

        return $ui = $pedido;
    }
    $cookie = (string) ($_COOKIE['aq_ui'] ?? '');
    if (in_array($cookie, $validos, true)) {
        return $ui = $cookie;
    }

    return $ui = (strtolower(trim((string) ($_ENV['ADMIN_UI'] ?? ''))) === 'hidro' ? 'hidro' : 'legado');
}

/** Atributos do <html> e script do tema (antes do CSS, para não piscar). */
function aq_admin_ui_head(): string
{
    if (aq_admin_ui() !== 'hidro') {
        return '';
    }

    return "<script>(function(){var t=null;try{t=localStorage.getItem('aq_tema')}catch(e){}"
        . "if(t!=='light'&&t!=='dark'){t=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}"
        . "var h=document.documentElement;h.setAttribute('data-ui','hidro');h.setAttribute('data-theme',t);})();</script>\n";
}
