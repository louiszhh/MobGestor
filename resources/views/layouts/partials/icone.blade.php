@php
    // Conjunto de icones em SVG (traco), usados na sidebar e na barra superior.
    $formas = [
        'dashboard' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'projetos' => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/>',
        'orcamentos' => '<path d="M7 3h7l4 4v14H7z"/><polyline points="14,3 14,7 18,7"/><line x1="10" y1="12" x2="15" y2="12"/><line x1="10" y1="16" x2="15" y2="16"/>',
        'clientes' => '<circle cx="9" cy="9" r="3"/><path d="M4 19c0-2.8 2.2-5 5-5s5 2.2 5 5"/><path d="M15 5.6a2.7 2.7 0 010 5.4"/><path d="M16 14.6c2 .4 3.5 2.2 3.5 4.4"/>',
        'materiais' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5"/><line x1="12" y1="12" x2="12" y2="21"/>',
        'estoque' => '<path d="M3 21V9l9-6 9 6v12"/><path d="M9 21v-6h6v6"/>',
        'movimentacoes' => '<line x1="7" y1="20" x2="7" y2="4"/><polyline points="4,7 7,4 10,7"/><line x1="17" y1="4" x2="17" y2="20"/><polyline points="14,17 17,20 20,17"/>',
        'funcionarios' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>',
        'producao' => '<rect x="6" y="4" width="12" height="17" rx="2"/><rect x="9" y="2.5" width="6" height="4" rx="1"/><polyline points="8.5,13 11,15.5 15.5,11"/>',
        'relatorios' => '<line x1="4" y1="20" x2="21" y2="20"/><rect x="6" y="11" width="3.2" height="7"/><rect x="11" y="7" width="3.2" height="11"/><rect x="16" y="13" width="3.2" height="5"/>',
        'configuracoes' => '<circle cx="12" cy="12" r="3.3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.1 5.1l2.1 2.1M16.8 16.8l2.1 2.1M18.9 5.1l-2.1 2.1M7.2 16.8l-2.1 2.1"/>',
        'menu' => '<line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>',
        'busca' => '<circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.5" y2="16.5"/>',
        'sino' => '<path d="M6 16V10a6 6 0 0112 0v6l1.5 2.2H4.5z"/><path d="M10 19.5a2 2 0 004 0"/>',
        'ajuda' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.2a2.5 2.5 0 014.9.8c0 1.7-2.5 2-2.5 3.6"/><line x1="12" y1="17" x2="12" y2="17.01"/>',
        'seta-baixo' => '<polyline points="6,9 12,15 18,9"/>',
        'sair' => '<path d="M15 4h3a2 2 0 012 2v12a2 2 0 01-2 2h-3"/><polyline points="9,8 5,12 9,16"/><line x1="5" y1="12" x2="15" y2="12"/>',
        'check' => '<polyline points="20,6 9,17 4,12"/>',
        'alerta' => '<path d="M12 3l9 16H3z"/><line x1="12" y1="10" x2="12" y2="14"/><line x1="12" y1="17" x2="12" y2="17.01"/>',
        'x-circulo' => '<circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
        'lapis' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><line x1="14" y1="6" x2="18" y2="10"/>',
        'lixeira' => '<polyline points="3,6 5,6 21,6"/><path d="M8 6V4h8v2M6 6l1 14h10l1-14"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>',
        'mais' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'lua' => '<path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/>',
        'sol' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/>',
        'scanner' => '<path d="M7 4H5a1 1 0 00-1 1v2M17 4h2a1 1 0 011 1v2M7 20H5a1 1 0 01-1-1v-2M17 20h2a1 1 0 001-1v-2"/><line x1="4" y1="12" x2="20" y2="12"/>',
    ];
@endphp
<svg class="icone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {!! $formas[$nome] ?? '' !!}
</svg>
