<?php
require_once __DIR__ . '/../config/config.php';

function esc($s){ return htmlspecialchars($s); }

function redirect($url){ header('Location: ' . $url); exit; }
?>