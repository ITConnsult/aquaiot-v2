#!/usr/bin/env python3
"""Converte modal-bg legados para Bootstrap lte-modal."""
import re
import sys
from pathlib import Path

MODALS = {
    'modalOrc': ('bi-receipt', 'modal-lg modal-dialog-scrollable', 'orcModalTitulo', ''),
    'modalOrcItens': ('bi-list-ul', 'modal-xl modal-dialog-scrollable', None, 'Itens do orçamento'),
    'modalOrcItem': ('bi-plus-circle', 'modal-dialog-scrollable', 'orcItemTitulo', ''),
    'modalOrcProduto': ('bi-box', 'modal-dialog-scrollable', 'orcProdTitulo', ''),
    'modalOrcServico': ('bi-tools', 'modal-dialog-scrollable', 'orcServTitulo', ''),
    'modalOrcKit': ('bi-collection', 'modal-dialog-scrollable', 'orcKitTitulo', ''),
    'modalOrcPagarCom': ('bi-cash-coin', '', None, 'Pagar comissão'),
    'modalOrcMeta': ('bi-bullseye', '', 'orcMetaTitulo', ''),
    'modalManutTipo': ('bi-wrench', '', 'modalManutTipoTitulo', ''),
    'modalManutContrato': ('bi-calendar-check', '', 'modalManutContratoTitulo', ''),
    'modalManutExecutar': ('bi-check2-circle', '', None, 'Executar manutenção'),
    'modalManutNova': ('bi-tools', 'modal-lg modal-dialog-scrollable', 'modalManutNovaTitulo', ''),
    'modalFornecedor': ('bi-building', '', 'modalFornecedorTitulo', ''),
    'modalHidroManual': ('bi-droplet', '', None, 'Leitura manual do hidrômetro'),
    'modalOrcConverterLead': ('bi-building-add', '', None, 'Converter lead em condomínio'),
    'modalPropItem': ('bi-puzzle', '', None, 'Novo item de composição'),
    'modalPlano': ('bi-box-seam', '', 'planoModalTitulo', 'Plano de serviço'),
    'modalPerfil': ('bi-shield-lock', '', 'perfilModalTitulo', 'Perfil de acesso'),
    'modalConfig': ('bi-gear', 'modal-xl modal-dialog-scrollable', None, 'Configuração Monitron'),
    'modalPreviewJson': ('bi-code-slash', 'modal-lg modal-dialog-scrollable', None, 'Preview do payload'),
    'modalBackup': ('bi-archive', '', None, 'Salvar backup'),
    'modalRestore': ('bi-arrow-counterclockwise', '', None, 'Restaurar backup'),
}


def strip_outer_modal(body: str) -> str:
    m = re.match(r'\s*<div class="modal"[^>]*>\s*', body, re.DOTALL)
    if not m:
        return body.strip()
    inner = body[m.end():].rstrip()
    if inner.endswith('</div>'):
        inner = inner[:-6].rstrip()
    return inner


def extract_h3(content: str):
    h3 = re.search(r'<h3([^>]*)>(.*?)</h3>', content, re.DOTALL)
    if not h3:
        return content, None, None
    attrs, inner = h3.group(1), h3.group(2)
    rest = (content[:h3.start()] + content[h3.end():]).strip()
    id_m = re.search(r'id="([^"]+)"', attrs)
    return rest, inner.strip(), id_m.group(1) if id_m else None


def clean_legacy_header(content: str) -> str:
    return re.sub(r'^\s*<div class="modal-header">.*?</div>\s*', '', content, count=1, flags=re.DOTALL).strip()


def extract_footer(content: str):
    m = re.search(r'(<div class="modal-footer"[^>]*>.*?</div>)\s*$', content, re.DOTALL)
    if m:
        return content[:m.start()].rstrip(), m.group(1)
    m = re.search(
        r'(<div style="display:flex[^"]*"[^>]*>.*?(?:closeModal|btn-danger|Cancelar|Fechar|Salvar).*?</div>)\s*$',
        content,
        re.DOTALL | re.IGNORECASE,
    )
    if m:
        foot = m.group(1)
        inner = re.sub(
            r'^<div[^>]*>',
            '<div class="modal-footer d-flex gap-2 justify-content-end flex-wrap">',
            foot,
            count=1,
        )
        return content[:m.start()].rstrip(), inner
    return content, ''


def convert_block(mid: str, body: str) -> str:
    icon, size, title_id_default, subtitle = MODALS.get(mid, ('bi-window', 'modal-dialog-scrollable', None, ''))
    inner = strip_outer_modal(body)
    inner = clean_legacy_header(inner)
    inner, h3_inner, h3_id = extract_h3(inner)
    inner, footer = extract_footer(inner)

    tid = title_id_default or h3_id
    plain_title = re.sub(r'<[^>]+>', '', h3_inner) if h3_inner else subtitle
    if tid:
        title_html = f'<h5 class="modal-title mb-0" id="{tid}">{plain_title}</h5>'
    elif h3_inner:
        title_html = f'<h5 class="modal-title mb-0">{h3_inner}</h5>'
    else:
        title_html = f'<h5 class="modal-title mb-0">{subtitle}</h5>'

    sub_html = ''
    if subtitle and h3_inner and not re.search(r'<span', h3_inner or ''):
        sub_html = f'<div class="small" style="color:var(--txt3)">{subtitle}</div>'

    size_cls = size.strip()
    dialog = f'modal-dialog {size_cls}'.strip() if size_cls else 'modal-dialog'

    footer_line = f'      {footer}\n' if footer else ''
    return f'''<div class="modal fade lte-modal" id="{mid}" tabindex="-1" aria-hidden="true">
  <div class="{dialog}">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <span class="lte-modal-icon"><i class="bi {icon}"></i></span>
          <div>{title_html}{sub_html}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body lte-modal-body--legacy">
{inner}
      </div>
{footer_line}    </div>
  </div>
</div>
'''


def find_modal_blocks(text: str):
    """Encontra blocos modal-bg com contagem de profundidade."""
    blocks = []
    i = 0
    while True:
        start = text.find('<div class="modal-bg" id="', i)
        if start < 0:
            break
        id_start = start + len('<div class="modal-bg" id="')
        id_end = text.find('"', id_start)
        mid = text[id_start:id_end]
        depth = 0
        j = start
        while j < len(text):
            if text.startswith('<div', j):
                depth += 1
                j = text.find('>', j) + 1
                continue
            if text.startswith('</div>', j):
                depth -= 1
                j += 6
                if depth == 0:
                    content_start = text.find('>', start) + 1
                    body = text[content_start:j - 6]
                    blocks.append((start, j, mid, body))
                    break
                continue
            j += 1
        i = j
    return blocks


def convert_file(path: Path):
    text = path.read_text(encoding='utf-8')
    blocks = find_modal_blocks(text)
    if not blocks:
        print(f'SKIP {path} (0 modals)')
        return
    out = []
    pos = 0
    for start, end, mid, inner_wrap in blocks:
        out.append(text[pos:start])
        # inner_wrap includes opening modal-bg tag through content before final </div>
        body = inner_wrap
        out.append(convert_block(mid, body))
        pos = end
    out.append(text[pos:])
    path.write_text(''.join(out), encoding='utf-8')
    print(f'OK {path} ({len(blocks)} modals)')


if __name__ == '__main__':
    for p in sys.argv[1:]:
        convert_file(Path(p))
