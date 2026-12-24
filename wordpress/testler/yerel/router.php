<?php $u=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
$r=strtr($u,['/medya/'=>'/wp-content/uploads/','/tema/'=>'/wp-content/themes/adacasa-theme/','/ek/'=>'/wp-content/plugins/adacasa-core/','/site/tema/'=>'/wp-content/themes/adacasa-theme/','/site/eklenti/'=>'/wp-content/plugins/adacasa-core/']);$f=__DIR__.'/site'.$r;
if($u!=='/'&&is_file($f)&&!str_ends_with($f,'.php')){$m=['js'=>'text/javascript','css'=>'text/css','svg'=>'image/svg+xml','woff2'=>'font/woff2','json'=>'application/json'];$x=pathinfo($f,PATHINFO_EXTENSION);header('Content-Type: '.($m[$x]??mime_content_type($f)));readfile($f);return true;}
if(is_file($f)&&str_ends_with($f,'.php')){chdir(dirname($f));require $f;return true;}
$_SERVER['SCRIPT_NAME']='/index.php';chdir(__DIR__.'/site');require __DIR__.'/site/index.php';
