<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function mgr_url($path = '') { return site_url('_manager' . ($path !== '' ? '/' . ltrim($path, '/') : '')); }

function csrf_input($token) { return '<input type="hidden" name="csrf_token" value="' . e($token) . '">'; }

/** 증감 표시: ▲ 12% / ▼ 5% */
function delta_label($now, $prev)
{
    if ($prev <= 0) return $now > 0 ? '신규' : '-';
    $d = round(($now - $prev) / $prev * 100);
    if ($d > 0) return '▲ ' . $d . '%';
    if ($d < 0) return '▼ ' . abs($d) . '%';
    return '변동 없음';
}

function delta_class($now, $prev)
{
    if ($prev <= 0) return '';
    return $now > $prev ? 'up' : ($now < $prev ? 'down' : '');
}
