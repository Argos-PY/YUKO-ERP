<?php
define('YUKO', 1);
require 'config/bootstrap.php';
if (!$me) {
    redirect('index.php');
}
$m = $_GET['m'] ?? 'inicio';
if (!can($m)) {
    http_response_code(403);
    exit('Acceso restringido.');
}
require 'modules/ui.php';
if ($_POST) {
    require 'modules/proses.php';
}
require 'modules/documentos/proses.php';
if (isset($_GET['api'])) {
    require 'modules/documentos/productos.php';
}
$empresa = row('SELECT * FROM empresa WHERE id=1');
require 'modules/informes/print.php';
$photo = val('SELECT imagen FROM fotos WHERE usuario=?', $uid);
$avatar = $photo ? '<img class="avatar" alt="Perfil" src="data:image/jpeg;base64,'.base64_encode($photo).'">' : '<b>'.h(mb_strtoupper(mb_substr($me['nombre'], 0, 1))).'</b>';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
ob_start();
try {
    if (in_array($m, $docs)) {
        require 'modules/documentos/view.php';
    } elseif (isset($masters[$m])) {
        require 'modules/referenciales/view.php';
    } elseif (in_array($m, ['informes','stock','traza','auditoria','pagos','arqueos'])) {
        require 'modules/informes/view.php';
    } elseif ($m === 'inicio') {
        require 'modules/inicio.php';
    } else {
        require 'modules/operaciones.php';
    }
} catch (Throwable $e) {
    ob_clean();
    echo '<div class="alert alert-warning">'.h(err($e)).' <a href="main.php">Volver</a></div>';
}
$content = ob_get_clean();
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($labels[$m])?> · YUKO 2.0</title>
<link rel="stylesheet" href="assets/adminlte.min.css"><link rel="stylesheet" href="assets/app.css">
<script src="assets/theme.js"></script></head><body data-user="<?=$uid?>" data-module="<?=$m?>">
<aside id="rail"><a class="brandmark" href="main.php"><img src="assets/yuko.png" alt="YUKO"></a>
<nav><?php foreach ($groups as $title => $group) {
    $links = '';
    foreach ($group as $k => $l) {
        if (can($k)) {
            $links .= '<a class="'.($m === $k ? 'selected' : '').'" href="?m='.$k.'">'.icon($icons[$k]).$l.'</a>';
        }
    }
    if ($links) {
        echo '<small>'.$title.'</small>'.$links;
    }
}?></nav><form method="post"><?=token()?><button name="accion" value="salir"><?=icon('log-out')?> Cerrar sesión</button></form></aside>
<div id="workspace"><header><button id="toggle" aria-label="Menú"><?=icon('menu')?></button><span class="crumb"><?=h($empresa['nombre'])?> &nbsp; / &nbsp; <?=h($labels[$m])?></span>
<div class="headtools"><input type="search" placeholder="Buscar módulo…" aria-label="Buscar módulo" id="searchNav">
<button id="theme" title="Cambiar tema"><?=icon('moon')?></button><a href="?m=ayuda" title="Ayuda"><?=icon('circle-help')?></a>
<a href="?m=perfil" class="person"><?=$avatar?><span><?=h($me['nombre'])?><small><?=h($me['rol'])?></small></span></a></div></header>
<main><?php if ($flash) {
    echo '<div role="alert" class="alert alert-'.$flash[0].'">'.h($flash[1]).'</div>';
}?>
<?php if ($m !== 'inicio'):?><div class="title"><h1><?=h($labels[$m])?></h1><span><?=date('d / m / Y')?></span></div><?php endif?>
<?=$content?></main><footer>YUKO &nbsp; / &nbsp; Taller de Programación &nbsp; · &nbsp; Sol Mariana Roa Sosa &nbsp; · &nbsp; Uso académico</footer></div>
<?php foreach (['jquery.min','bootstrap.bundle.min','adminlte.min','lucide.min','chart.umd','app'] as $file) {
    echo '<script src="assets/'.$file.'.js"></script>';
}?>
</body></html>
