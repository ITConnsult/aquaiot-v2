#!/usr/bin/env python3
"""Converte modal-body lte-modal-body--legacy → Bootstrap nativo (form-label, form-control)."""
import re
import sys
from pathlib import Path

INPUT_RE = re.compile(
    r'(<input\b(?![^>]*\bclass=)([^>]*\bid="([^"]+)"[^>]*)>)',
    re.IGNORECASE,
)
SELECT_INLINE = re.compile(
    r'<select\b([^>]*)\bstyle="[^"]*"([^>]*)>',
    re.IGNORECASE,
)
TEXTAREA_RE = re.compile(
    r'(<textarea\b(?![^>]*\bclass=)([^>]*\bid="([^"]+)"[^>]*)>)',
    re.IGNORECASE,
)
TEXTAREA_INLINE = re.compile(
    r'(<textarea\b[^>]*)\bstyle="[^"]*"([^>]*>)',
    re.IGNORECASE,
)


def add_input_classes(text: str) -> str:
    def repl_no_class(m):
        tag = m.group(1)
        id_ = m.group(3)
        t = tag.lower()
        if 'type="checkbox"' in t or 'type="radio"' in t or 'type="hidden"' in t or 'type="file"' in t:
            if 'type="file"' in t:
                return f'<input class="form-control form-control-sm"{m.group(2)}>'
            return tag
        if 'type="color"' in t:
            return f'<input class="form-control form-control-color"{m.group(2)}>'
        return f'<input class="form-control form-control-sm"{m.group(2)}>'

    text = INPUT_RE.sub(repl_no_class, text)

    def repl_has_class(m):
        pre, id_, cls, post = m.group(1), m.group(3), m.group(4), m.group(5)
        t = pre.lower()
        if 'form-control' in cls or 'form-check-input' in cls:
            return m.group(0)
        if 'type="checkbox"' in t or 'type="radio"' in t or 'type="hidden"' in t:
            return m.group(0)
        return f'<input class="form-control form-control-sm {cls.strip()}"{pre[pre.find(" "):].split("class=", 1)[0]}{post}'

    # simpler: append form-control if missing
    def fix_input(m):
        full = m.group(0)
        if 'form-control' in full or 'form-check-input' in full or 'type="hidden"' in full:
            return full
        if 'class="' in full:
            return full.replace('class="', 'class="form-control form-control-sm ', 1)
        return full.replace('<input', '<input class="form-control form-control-sm"', 1)

    text = re.sub(r'<input\b[^>]+>', fix_input, text, flags=re.IGNORECASE)
    return text


def add_select_classes(text: str) -> str:
    text = SELECT_INLINE.sub(r'<select\1\2>', text)
    text = re.sub(
        r'<select\b([^>]*)\bclass="([^"]*)"([^>]*)>',
        lambda m: m.group(0)
        if 'form-select' in m.group(2)
        else f'<select{m.group(1)}class="form-select form-select-sm {m.group(2).strip()}"{m.group(3)}>',
        text,
        flags=re.IGNORECASE,
    )
    text = re.sub(
        r'<select\b(?![^>]*class=)([^>]*)>',
        r'<select class="form-select form-select-sm"\1>',
        text,
        flags=re.IGNORECASE,
    )
    return text


def add_textarea_classes(text: str) -> str:
    text = TEXTAREA_INLINE.sub(r'\1\2', text)
    text = re.sub(
        r'<textarea\b([^>]*)\bclass="([^"]*)"([^>]*)>',
        lambda m: m.group(0)
        if 'form-control' in m.group(2)
        else f'<textarea{m.group(1)}class="form-control form-control-sm {m.group(2).strip()}"{m.group(3)}>',
        text,
        flags=re.IGNORECASE,
    )
    text = re.sub(
        r'<textarea\b(?![^>]*class=)([^>]*)>',
        r'<textarea class="form-control form-control-sm"\1>',
        text,
        flags=re.IGNORECASE,
    )
    return text


def convert_labels(text: str) -> str:
    # form-group label without class
    text = re.sub(
        r'(<div class="form-group[^"]*"[^>]*>\s*)<label(?![^>]*class=)([^>]*)>',
        r'\1<label class="form-label"\2>',
        text,
        flags=re.IGNORECASE,
    )
    text = re.sub(
        r'(<div class="mb-3[^"]*"[^>]*>\s*)<label(?![^>]*class=)([^>]*)>',
        r'\1<label class="form-label"\2>',
        text,
        flags=re.IGNORECASE,
    )
    # standalone label in form-group context
    text = re.sub(
        r'(<label)(?![^>]*class=)(?![^>]*for=)([^>]*>)([^<]+)(</label>\s*<input id="([^"]+)")',
        r'\1 class="form-label" for="\5"\2\3\4',
        text,
        flags=re.IGNORECASE,
    )
    return text


def convert_form_groups(text: str) -> str:
    text = re.sub(r'<div class="form-group form-group--mt"', '<div class="mb-3 mt-2"', text)
    text = re.sub(r'<div class="form-group"(?=\s)', '<div class="mb-3"', text)
    text = re.sub(r'<div class="form-group" ', '<div class="mb-3" ', text)
    return text


def convert_grids(text: str) -> str:
    text = re.sub(
        r'<div class="form-grid form-grid-3">',
        '<div class="row g-3">',
        text,
    )
    text = re.sub(
        r'<div class="form-grid"(?=[\s>])',
        '<div class="row g-3"',
        text,
    )
    text = re.sub(
        r'(<div class="form-group[^"]*"[^>]*style="margin:0"[^>]*>)',
        r'<div class="col-md-4 col-sm-6"><div class="mb-0">',
        text,
    )
    # close orphaned cols - too risky, skip auto-close
    text = re.sub(
        r'style="display:grid;grid-template-columns:1fr 1fr;gap:\.8rem"',
        'class="row g-3"',
        text,
    )
    text = re.sub(
        r'style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:\.8rem"',
        'class="row g-3"',
        text,
    )
    text = re.sub(
        r'style="display:grid;grid-template-columns:1fr 1fr;gap:\.6rem"',
        'class="row g-3"',
        text,
    )
    return text


def normalize_footers(text: str) -> str:
    text = re.sub(
        r'<button class="btn btn-danger" onclick="closeModal\(',
        r'<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal(',
        text,
    )
    text = re.sub(
        r'<button type="button" class="btn btn-danger" onclick="closeModal\(',
        r'<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" onclick="closeModal(',
        text,
    )
    text = re.sub(
        r'class="btn btn-primary"(?![^>]*btn-sm)',
        'class="btn btn-sm btn-primary"',
        text,
    )
    text = re.sub(
        r'class="btn btn-success"(?![^>]*btn-sm)',
        'class="btn btn-sm btn-success"',
        text,
    )
    return text


def convert_cfg_tabs(text: str) -> str:
    if 'cfg-tab-btn' not in text:
        return text
    text = re.sub(
        r'<div style="display:flex;gap:\.3rem;margin-bottom:1\.2rem;border-bottom:1px solid rgba\(255,255,255,\.08\);padding-bottom:\.5rem">',
        '<ul class="nav nav-pills nav-sm flex-wrap gap-1 mb-3 lte-cfg-nav" role="tablist">',
        text,
    )
    text = re.sub(
        r'<button class="cfg-tab-btn active" onclick="switchCfgTab\(\'([^\']+)\',this\)">([^<]+)</button>',
        r'<li class="nav-item"><button type="button" class="nav-link cfg-tab-btn active" onclick="switchCfgTab(\'\1\',this)">\2</button></li>',
        text,
    )
    text = re.sub(
        r'<button class="cfg-tab-btn" onclick="switchCfgTab\(\'([^\']+)\',this\)">([^<]+)</button>',
        r'<li class="nav-item"><button type="button" class="nav-link cfg-tab-btn" onclick="switchCfgTab(\'\1\',this)">\2</button></li>',
        text,
    )
    text = text.replace(
        '<button class="cfg-tab-btn" onclick="switchCfgTab(\'manutencao_cfg\',this)">🔧 Manutenção</button>',
        '<li class="nav-item"><button type="button" class="nav-link cfg-tab-btn" onclick="switchCfgTab(\'manutencao_cfg\',this)">🔧 Manutenção</button></li>\n    </ul>',
        1,
    )
    text = re.sub(
        r'<div class="form-section-title">',
        '<div class="lte-form-section-title">',
        text,
    )
    return text


def process(text: str) -> str:
    text = text.replace('class="modal-body lte-modal-body--legacy"', 'class="modal-body"')
    text = convert_form_groups(text)
    text = convert_labels(text)
    text = add_input_classes(text)
    text = add_select_classes(text)
    text = add_textarea_classes(text)
    text = convert_grids(text)
    text = convert_cfg_tabs(text)
    text = normalize_footers(text)
    return text


def main():
    for p in sys.argv[1:]:
        path = Path(p)
        original = path.read_text(encoding='utf-8')
        updated = process(original)
        path.write_text(updated, encoding='utf-8')
        n = original.count('lte-modal-body--legacy') - updated.count('lte-modal-body--legacy')
        print(f'OK {path} (removed {n} legacy markers, remaining {updated.count("lte-modal-body--legacy")})')


if __name__ == '__main__':
    main()
