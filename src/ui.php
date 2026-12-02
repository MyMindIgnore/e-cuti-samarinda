<?php
/** Komponen UI bersama (port dari components/ui/*). */

declare(strict_types=1);

namespace App;

function statusBadge(string $status): string
{
    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border ' . statusBadgeClass($status) . '">'
        . '<span class="w-1.5 h-1.5 rounded-full ' . (STATUS_DOT[$status] ?? 'bg-gray-500') . '"></span>'
        . e(statusLabel($status)) . '</span>';
}

/** Judul halaman + subjudul + tombol aksi. */
function pageHeader(string $title, string $subtitle = '', string $actionHtml = ''): string
{
    return '<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 print:hidden">'
        . '<div><h1 class="text-xl sm:text-2xl font-bold text-gray-800">' . e($title) . '</h1>'
        . ($subtitle !== '' ? '<p class="text-sm text-gray-500 mt-0.5">' . e($subtitle) . '</p>' : '')
        . '</div>'
        . ($actionHtml !== '' ? '<div class="flex gap-2 flex-shrink-0 print:hidden">' . $actionHtml . '</div>' : '')
        . '</div>';
}

/** Tombol. Varian: primary secondary danger success warning ghost gold. Ukuran: sm md lg. */
function btn(string $label, string $variant = 'primary', string $size = 'md', string $attrs = ''): string
{
    $base = 'inline-flex items-center justify-center gap-1.5 font-medium rounded-lg transition-colors disabled:opacity-60 disabled:cursor-not-allowed';
    $sizes = ['sm' => 'px-3 py-1.5 text-xs', 'md' => 'px-4 py-2 text-sm', 'lg' => 'px-5 py-2.5 text-base'];
    $vars = [
        'primary'   => 'bg-maroon-800 hover:bg-maroon-900 text-white',
        'secondary' => 'bg-white border border-gray-300 hover:bg-gray-50 text-gray-700',
        'danger'    => 'bg-red-600 hover:bg-red-700 text-white',
        'success'   => 'bg-green-600 hover:bg-green-700 text-white',
        'warning'   => 'bg-amber-500 hover:bg-amber-600 text-white',
        'ghost'     => 'hover:bg-gray-100 text-gray-600',
        'gold'      => 'bg-gold-500 hover:bg-gold-600 text-maroon-900',
    ];
    return '<button type="button" class="' . $base . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($vars[$variant] ?? $vars['primary']) . '" ' . $attrs . '>' . $label . '</button>';
}

/** Link bergaya tombol. */
function btnLink(string $href, string $label, string $variant = 'primary', string $size = 'md', string $attrs = ''): string
{
    $base = 'inline-flex items-center justify-center gap-1.5 font-medium rounded-lg transition-colors';
    $sizes = ['sm' => 'px-3 py-1.5 text-xs', 'md' => 'px-4 py-2 text-sm', 'lg' => 'px-5 py-2.5 text-base'];
    $vars = [
        'primary'   => 'bg-maroon-800 hover:bg-maroon-900 text-white',
        'secondary' => 'bg-white border border-gray-300 hover:bg-gray-50 text-gray-700',
        'danger'    => 'bg-red-600 hover:bg-red-700 text-white',
        'success'   => 'bg-green-600 hover:bg-green-700 text-white',
        'warning'   => 'bg-amber-500 hover:bg-amber-600 text-white',
        'ghost'     => 'hover:bg-gray-100 text-gray-600',
        'gold'      => 'bg-gold-500 hover:bg-gold-600 text-maroon-900',
    ];
    return '<a href="' . e($href) . '" class="' . $base . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($vars[$variant] ?? $vars['primary']) . '" ' . $attrs . '>' . $label . '</a>';
}

function inputField(string $id, string $name, string $value = '', string $type = 'text', string $attrs = ''): string
{
    return '<input id="' . e($id) . '" name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500" ' . $attrs . '>';
}

function labelField(string $for, string $text, bool $required = false): string
{
    return '<label for="' . e($for) . '" class="block text-sm font-medium text-gray-700 mb-1">' . e($text)
        . ($required ? ' <span class="text-red-500">*</span>' : '') . '</label>';
}

function selectField(string $id, string $name, array $options, string $selected = '', string $attrs = ''): string
{
    $h = '<select id="' . e($id) . '" name="' . e($name) . '" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500" ' . $attrs . '>';
    foreach ($options as $val => $label) {
        $sel = ((string)$val === (string)$selected) ? ' selected' : '';
        $h .= '<option value="' . e((string)$val) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $h . '</select>';
}

function textareaField(string $id, string $name, string $value = '', string $attrs = ''): string
{
    return '<textarea id="' . e($id) . '" name="' . e($name) . '" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:border-maroon-500" ' . $attrs . '>' . e($value) . '</textarea>';
}

/** Kartu putih. */
function cardOpen(string $class = ''): string
{
    return '<div class="bg-white rounded-xl shadow-sm border border-gray-200 ' . e($class) . '">';
}
function cardHeader(string $inner, string $class = ''): string
{
    return '<div class="px-5 py-4 border-b border-gray-100 ' . e($class) . '">' . $inner . '</div>';
}

/** Bilah progres jatah cuti (maroon -> gold). */
function progressBar(float $persen, string $class = ''): string
{
    $p = max(0, min(100, $persen));
    return '<div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden ' . e($class) . '">'
        . '<div class="h-full rounded-full bg-gradient-to-r from-maroon-800 to-gold-500 transition-all" style="width:' . $p . '%"></div></div>';
}

/** Keadaan kosong. */
function emptyState(string $title, string $desc = '', string $icon = 'inbox'): string
{
    return '<div class="px-5 py-12 text-center">'
        . '<i data-lucide="' . e($icon) . '" class="w-12 h-12 mx-auto text-gray-300"></i>'
        . '<p class="mt-3 font-medium text-gray-700">' . e($title) . '</p>'
        . ($desc !== '' ? '<p class="text-sm text-gray-400 mt-1">' . e($desc) . '</p>' : '')
        . '</div>';
}

/** Indikator memuat. */
function loadingSpinner(string $text = 'Memuat...'): string
{
    return '<div class="px-5 py-12 text-center text-sm text-gray-500">'
        . '<div class="w-8 h-8 mx-auto border-[3px] border-maroon-200 border-t-maroon-800 rounded-full animate-spin"></div>'
        . '<p class="mt-3">' . e($text) . '</p></div>';
}

/** Modal generik (tersembunyi by default; dibuka via openModal('id')). */
function modalOpen(string $id, string $title, string $size = 'md'): string
{
    $w = ['sm' => 'max-w-sm', 'md' => 'max-w-lg', 'lg' => 'max-w-2xl', 'xl' => 'max-w-4xl'][$size] ?? 'max-w-lg';
    return '<div id="' . e($id) . '" class="modal-backdrop hidden">'
        . '<div class="modal-box ' . $w . '">'
        . '<div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">'
        . '<h3 class="font-semibold text-gray-800">' . e($title) . '</h3>'
        . '<button type="button" data-close-modal="' . e($id) . '" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400"><i data-lucide="x" class="w-5 h-5"></i></button>'
        . '</div><div class="px-5 py-4">';
}
function modalClose(): string
{
    return '</div></div></div>';
}

/** Kartu statistik dashboard. */
function statCard(string $label, string $value, string $icon, string $iconClass = 'bg-maroon-50 text-maroon-800'): string
{
    return '<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 sm:p-5 flex items-center gap-4">'
        . '<div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center flex-shrink-0 ' . e($iconClass) . '">'
        . '<i data-lucide="' . e($icon) . '" class="w-5 h-5 sm:w-6 sm:h-6"></i></div>'
        . '<div class="min-w-0"><p class="text-2xl sm:text-3xl font-bold text-gray-800">' . $value . '</p>'
        . '<p class="text-xs sm:text-sm text-gray-500 truncate">' . e($label) . '</p></div></div>';
}
