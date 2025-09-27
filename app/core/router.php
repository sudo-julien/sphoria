<?php
$GLOBALS['__routes'] = [];

if (!function_exists('route')) {
function route($method, string $pattern, $handler, array $opts=[]): void {
  $methods = (array)$method;

  // Normaliza formato array handler
  if (is_array($handler)) {
    $tmp = $handler; $handler = $tmp[0] ?? null; unset($tmp[0]);
    foreach ($tmp as $k=>$v) if (is_string($k)) $opts[$k] = $v;
  }

  $pattern = '/' . ltrim($pattern, '/');
  $compiled = compile_route_regex($pattern);

  $GLOBALS['__routes'][] = [
    'methods'=>array_map('strtoupper',$methods),
    'pattern'=>$pattern, 'regex'=>$compiled['regex'], 'vars'=>$compiled['vars'],
    'handler'=>$handler, 'opts'=>$opts,
  ];
}
}

if (!function_exists('get')) {
function get($p,$h,$o=[]) { route('GET',$p,$h,$o); }
}
if (!function_exists('post')) {
function post($p,$h,$o=[]) { route('POST',$p,$h,$o); }
}
if (!function_exists('any')) {
function any($p,$h,$o=[]) { route(['GET','POST','PUT','PATCH','DELETE'],$p,$h,$o); }
}

if (!function_exists('compile_route_regex')) {
function compile_route_regex(string $pattern): array {
  $vars=[]; $regex=preg_replace_callback('/\{([\w]+)(?::([^}]+))?\}/',function($m)use(&$vars){
    $vars[]=$m[1]; $r=$m[2]??'[^/]+'; return '(?P<'.$m[1].'>'.$r.')';
  },$pattern);
  return ['regex'=>'#^'.$regex.'$#','vars'=>$vars];
}
}

if (!function_exists('dispatch')) {
function dispatch(): void {
  $method=$_SERVER['REQUEST_METHOD'];
  $path=parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
  foreach($GLOBALS['__routes'] as $r){
    if(!in_array($method,$r['methods'],true)) continue;
    if(!preg_match($r['regex'],$path,$m)) continue;

    // middlewares
    if(!empty($r['opts']['middleware'])){
      foreach((array)$r['opts']['middleware'] as $mw){
        if($mw==='auth' && !auth_check()){ redirect('/login'); return; }
      }
    }

    $h=$r['handler'];
    if(is_callable($h)) { $h($m); return; }
    if(is_string($h) && strpos($h,'@')!==false){
      [$ctrl,$meth]=explode('@',$h,2);
      $fqcn="\\App\\Controllers\\{$ctrl}";
      if(!class_exists($fqcn)){ http_response_code(500); echo "Controlador {$fqcn} no existe"; return; }
      $obj=new $fqcn;
      if(!method_exists($obj,$meth)){ http_response_code(500); echo "Método {$meth} no existe en {$fqcn}"; return; }
      $obj->{$meth}($m); return;
    }
    http_response_code(500); echo "Handler inválido"; return;
  }
  http_response_code(404); echo error_card('404','Página no encontrada.');
}
}
