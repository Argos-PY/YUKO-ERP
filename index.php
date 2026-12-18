<?php
define('YUKO', 1);
require 'config/bootstrap.php';
if ($me) {
    redirect('main.php');
}
$error = '';
$import = isset($_GET['migrar']) && !$installed;
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1']);
if (!$installed && !$local) {
    exit('Completá la instalación desde localhost.');
}
if ($_POST) {
    try {
        validToken();
        $user = txt('usuario', true, 50);
        $pass = $_POST['clave'] ?? '';
        if (!$installed) {
            ok(txt('modo') === 'instalar' && $local && ($import || (strlen($pass) >= 10 && strlen($pass) <= 72 && $pass === ($_POST['confirmar'] ?? null))), 'Usá entre 10 y 72 bytes y repetí la clave.');
            ok(val("SELECT GET_LOCK('yuko_instalar',5)") == 1);
            if (!$exists) {
                $db->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4");
                $db->select_db($dbname);
            }
            if (!val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=?", $dbname)) {
                $db->multi_query(file_get_contents('sql/yuko.sql'));
                while ($db->more_results()) {
                    $db->next_result();
                }
            }
            ok(val('SELECT COUNT(*) FROM usuarios') == 0 && val('SELECT COUNT(*) FROM empresa') == 1 && val('SELECT COUNT(*) FROM v_caja') == 0, 'La base debe estar vacía o recién creada con yuko.sql.');
            $db->begin_transaction();
            if ($import) {
                require 'config/importar.php';
                $uid = importarAnterior(txt('base', true, 64), $user, $pass);
                audit('Migración', 'Copia de YUKO 1.0 verificada');
            } else {
                $uid = saveRow('usuarios', ['nombre' => txt('nombre', true, 100),'usuario' => $user,'clave' => password_hash($pass, PASSWORD_DEFAULT),'rol' => 'Administrador']);
                if (isset($_POST['demo'])) {
                    require 'config/demo.php';
                }
                audit('Instalación', 'Inicio del entorno local');
            }
            $db->commit();
        }
        $u = row('SELECT * FROM usuarios WHERE usuario=? AND activo=1', $user);
        if (!$u || !password_verify($pass, $u['clave'])) {
            usleep(600000);
            throw new DomainException('Usuario o contraseña incorrectos.');
        }
        session_regenerate_id(true);
        $uid = $u['id'];
        $_SESSION = ['uid' => $uid,'time' => time(),'version' => hash('sha256', $u['clave']),'csrf' => bin2hex(random_bytes(32))];
        audit('Acceso', 'Sesión iniciada');
        redirect('main.php');
    } catch (Throwable $e) {
        $db->rollback();
        $error = err($e);
    }
}
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>YUKO · Acceso</title><link rel="stylesheet" href="assets/adminlte.min.css"><link rel="stylesheet" href="assets/app.css">
<body class="login"><main><section class="brand"><small>YUKO 2.0 &nbsp; / &nbsp; GESTIÓN INTEGRAL</small><h1>De la planta<br>al <em>tereré.</em></h1><p>Compras, producción y ventas conectadas por lote.</p><div class="sprout"></div></section>
<section class="access"><form method="post"><img src="assets/yuko.png" alt="YUKO" width="164">
<h2><?=$installed ? 'Iniciar sesión' : ($import ? 'Importar YUKO 1.0' : 'Configurar YUKO 2.0')?></h2>
<p><?=$installed ? 'Ingresá con tu cuenta para continuar.' : ($import ? 'Ingresá la cuenta administradora anterior. Se copiarán sus datos a una base independiente.' : 'Creá tu cuenta o recuperá los datos de la versión anterior.')?></p>
<?php if ($error) {
    echo '<div class="alert alert-danger">'.h($error).'</div>';
}echo token()?>
<?php if (!$installed):?><input type="hidden" name="modo" value="instalar"><?php if ($import):?><label>Base de origen<input name="base" value="yuko_erp" required></label><a href="index.php">Volver</a><?php else:?><a class="btnx" href="?migrar=1">Importar YUKO 1.0 →</a><label>Nombre completo<input name="nombre" required></label><?php endif?><?php endif?>
<label>Usuario<input name="usuario" required maxlength="50" autocomplete="username"></label>
<label>Contraseña<input type="password" name="clave" required autocomplete="<?=$installed ? 'current' : 'new'?>-password"></label>
<?php if (!$installed && !$import):?><label>Repetir contraseña (mín. 10 caracteres)<input type="password" name="confirmar" required minlength="10"></label>
<label><input type="checkbox" name="demo" checked> Incluir catálogo y timbrado ficticios para practicar</label><?php endif?>
<button class="primary wide"><?=$installed ? 'Ingresar' : ($import ? 'Copiar e ingresar' : 'Crear e ingresar')?> &nbsp; →</button>
<a href="LEEME.html">Guía de instalación y uso</a><br><br><small>ENTORNO ACADÉMICO &nbsp; · &nbsp; PARAGUAY</small></form></section></main></body></html>
