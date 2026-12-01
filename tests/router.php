<?php
// Used only by the tests: PHP's built-in server ignores .htaccess, so this
// reads the clean URL rules from public/.htaccess and applies them.
$public = dirname(__DIR__) . '/public';
$path = ltrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$file = $path === '' ? 'index.php' : null;

preg_match_all('/^RewriteRule (\^\S+\$) (\S+\.php) \[L\]/m', file_get_contents("$public/.htaccess"), $rules, PREG_SET_ORDER);
foreach ($rules as [, $pattern, $target]) {
    if ($file === null && preg_match("#$pattern#", $path, $m)) {
        $file = str_replace('$1', $m[1] ?? '', $target);
    }
}
if ($file !== null) {
    $_SERVER['SCRIPT_NAME'] = "/$file";
    require "$public/$file";
    return true;
}
if (is_file("$public/$path") && !str_ends_with($path, '.php')) {
    return false; // images, CSS and scripts
}
http_response_code(404);
echo 'Not found';
return true;
