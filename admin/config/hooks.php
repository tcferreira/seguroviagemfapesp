<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$hook['pre_system'][] = array(
    'class'    => 'WhoopsHook',
    'function' => 'bootWhoops',
    'filename' => 'WhoopsHook.php',
    'filepath' => 'hooks'
);

// Qualquer POST no admin limpa o cache de página do site.
$hook['post_controller'][] = array(
    'class'    => 'LimparCacheSite',
    'function' => 'limpar',
    'filename' => 'LimparCacheSite.php',
    'filepath' => 'hooks'
);
