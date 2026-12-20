<?php
/**
 * Static checks for a XenForo 2.3 add-on, run against a local XenForo install's code.
 *
 *   php scripts/validate_addon.php <xenforo_root> <addon_dir> <Vendor/AddOn>
 *
 * Checks: _data XML shape against XenForo's own importers, phrase references,
 * template compilation with XenForo's compiler, template modifications (match
 * exactly once, modified template still compiles), PHP lint, every class loaded
 * on top of the real core classes (so PHP checks override signatures), listener
 * events and callbacks, route controllers, view templates and version_id.
 *
 * It only reads code: it never connects to the forum's database or changes the
 * install. It does not replace installing the add-on on a test board.
 */

if (($argv[1] ?? '') === '--load-class')
{
	// child process: load one class with XFCP aliases resolved from class_extensions.xml
	[, , $root, $dir, $addonId, $class] = $argv;
	$method = $argv[6] ?? null;
	bootstrap($root, $dir, $addonId);
	if (!class_exists($class)) { echo 'NOT FOUND'; exit(0); }
	if ($method !== null && !is_callable([$class, $method])) { echo "METHOD $method IS NOT CALLABLE"; exit(0); }
	echo 'LOADED';
	exit(0);
}

function bootstrap($root, $dir, $addonId)
{
	require_once $root . '/src/XF.php';
	XF::start($root);
	$prefix = str_replace('/', '\\', $addonId) . '\\';
	$ext = [];
	$f = $dir . '/_data/class_extensions.xml';
	if (file_exists($f))
	{
		foreach (simplexml_load_file($f)->extension as $e) $ext[(string)$e['to_class']] = (string)$e['from_class'];
	}
	spl_autoload_register(function ($class) use ($dir, $prefix, $ext) {
		// XFCP_Foo proxy: alias it to the class being extended
		$short = substr($class, strrpos($class, '\\') + 1);
		if (strpos($short, 'XFCP_') === 0)
		{
			$to = substr($class, 0, strrpos($class, '\\') + 1) . substr($short, 5);
			if (isset($ext[$to])) { class_alias($ext[$to], $class); return; }
		}
		if (strpos($class, $prefix) === 0)
		{
			$file = $dir . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
			if (file_exists($file)) require $file;
		}
	});
}

if ($argc < 4)
{
	fwrite(STDERR, "usage: php validate_addon.php <xenforo_root> <addon_dir> <Vendor/AddOn>\n");
	exit(2);
}
[$self, $root, $dir, $addonId] = $argv;
$root = rtrim($root, '/\\'); $dir = rtrim($dir, '/\\');
bootstrap($root, $dir, $addonId);

$errors = 0; $checks = 0;
function ok($msg) { global $checks; $checks++; }
function fail($msg) { global $errors, $checks; $errors++; $checks++; echo "FAIL  $msg\n"; }

// ---------- 1. XML shape vs XenForo's own importers ----------
$types = [];
foreach (glob($root . '/src/XF/AddOn/DataType/*.php') as $f) {
	$src = file_get_contents($f);
	if (!preg_match("/getContainerTag\(\)\s*\{\s*return '(\w+)'/", $src, $c)) continue;
	preg_match("/getChildTag\(\)\s*\{\s*return '(\w+)'/", $src, $ch);
	$attrs = [];
	if (preg_match('/getMappedAttributes\(\)\s*\{(.*?)\}/s', $src, $m)) {
		preg_match_all("/'(\w+)'/", $m[1], $mm); $attrs = $mm[1];
	}
	$types[$c[1]] = ['child' => $ch[1] ?? null, 'attrs' => $attrs, 'file' => basename($f)];
}
$extraAttrs = ['phrase' => ['global_cache']];
$childElements = ['option' => ['default_value', 'edit_format_params', 'sub_options', 'relation'], 'modification' => ['find', 'replace']];
$xml = [];
foreach (glob($dir . '/_data/*.xml') as $f) {
	$name = basename($f);
	$doc = simplexml_load_file($f, 'SimpleXMLElement', LIBXML_NOCDATA);
	if (!$doc) { fail("$name: not well-formed XML"); continue; }
	$root_tag = $doc->getName();
	if (!isset($types[$root_tag])) { fail("$name: no importer uses <$root_tag>"); continue; }
	$t = $types[$root_tag];
	if (basename($name, '.xml') !== $root_tag) { fail("$name: file name should be $root_tag.xml"); }
	foreach ($doc->children() as $child) {
		if ($child->getName() !== $t['child']) { fail("$name: <{$child->getName()}> should be <{$t['child']}>"); continue; }
		foreach ($child->attributes() as $a => $v) {
			if (!in_array($a, $t['attrs']) && !in_array($a, $extraAttrs[$t['child']] ?? [])) fail("$name: <{$t['child']}> attribute '$a' is not imported (".$t['file'].")");
			else ok('');
		}
		foreach ($child->children() as $sub) {
			if (!in_array($sub->getName(), $childElements[$t['child']] ?? [])) fail("$name: unexpected child <{$sub->getName()}>");
		}
	}
	$xml[$root_tag] = $doc;
}

// ---------- 2. Phrases ----------
$corePhrases = [];
foreach (simplexml_load_file($root . '/src/addons/XF/_data/phrases.xml')->phrase as $p) $corePhrases[(string)$p['title']] = true;
$ours = [];
foreach ($xml['phrases']->phrase ?? [] as $p) $ours[(string)$p['title']] = true;
$needPhrase = function ($title, $where) use ($corePhrases, &$ours) {
	if (isset($ours[$title]) || isset($corePhrases[$title])) ok(''); else fail("phrase '$title' used in $where does not exist");
};
foreach ($xml['options']->option ?? [] as $o) { $needPhrase('option.' . $o['option_id'], 'options.xml'); $needPhrase('option_explain.' . $o['option_id'], 'options.xml'); }
foreach ($xml['option_groups']->group ?? [] as $g) { $needPhrase('option_group.' . $g['group_id'], 'option_groups.xml'); }
foreach ($xml['permissions']->permission ?? [] as $p) { $needPhrase('permission.' . $p['permission_group_id'] . '_' . $p['permission_id'], 'permissions.xml'); }
foreach ($xml['permission_interface_groups']->interface_group ?? [] as $g) { $needPhrase('permission_interface.' . $g['interface_group_id'], 'permission_interface_groups.xml'); }
foreach ($xml['widget_positions']->widget_position ?? [] as $w) { $needPhrase('widget_pos.' . $w['position_id'], 'widget_positions.xml'); }
foreach ($xml['navigation']->navigation_entry ?? [] as $n) { $needPhrase('nav.' . $n['navigation_id'], 'navigation.xml'); }
$scanPhrases = function ($text, $where) use ($needPhrase) {
	preg_match_all("/phrase\(\s*'([\w.:]+)'/", $text, $m);
	foreach (array_unique($m[1]) as $p) $needPhrase($p, $where);
};

// ---------- 3. Templates compile with XenForo's compiler ----------
$compiler = new \XF\Template\Compiler();
$ourTemplates = [];
foreach ($xml['templates']->template ?? [] as $tpl) {
	$title = (string)$tpl['title']; $ourTemplates[(string)$tpl['type'] . ':' . $title] = true;
	try { $compiler->compile((string)$tpl); ok(''); }
	catch (\Throwable $e) { fail("template $title does not compile: " . $e->getMessage()); }
	$scanPhrases((string)$tpl, "template $title");
}
// template modifications: the find text must exist in the core template, and the
// modified template must still compile
$coreTemplates = [];
foreach (simplexml_load_file($root . '/src/addons/XF/_data/templates.xml', 'SimpleXMLElement', LIBXML_NOCDATA)->template as $tpl)
	$coreTemplates[(string)$tpl['type'] . ':' . (string)$tpl['title']] = (string)$tpl;
foreach ($xml['template_modifications']->modification ?? [] as $mod) {
	$key = $mod['type'] . ':' . $mod['template'];
	if (!isset($coreTemplates[$key])) { fail("modification {$mod['modification_key']}: template $key not found"); continue; }
	$find = (string)$mod->find; $replace = (string)$mod->replace; $action = (string)$mod['action'];
	if ($action === 'callback') { echo "skip  {$mod['modification_key']}: callback modifications aren't checked\n"; continue; }
	if ($action === 'preg_replace') { $count = @preg_match_all($find, $coreTemplates[$key]); if ($count === false) { fail("modification {$mod['modification_key']}: invalid regex"); continue; } }
	else { $count = substr_count($coreTemplates[$key], $find); }
	if ($count !== 1) { fail("modification {$mod['modification_key']}: find text matches $count times in $key (should be exactly once)"); continue; }
	$modified = $action === 'preg_replace' ? preg_replace($find, $replace, $coreTemplates[$key]) : str_replace($find, str_replace('$0', $find, $replace), $coreTemplates[$key]);
	try { $compiler->compile($modified); ok(''); echo "ok    {$mod['modification_key']} matches once and $key still compiles\n"; }
	catch (\Throwable $e) { fail("modification {$mod['modification_key']} breaks $key: " . $e->getMessage()); }
	$scanPhrases($replace, "modification {$mod['modification_key']}");
}

// ---------- 4. PHP: lint, then load every class on top of the real core ----------
$php = PHP_BINARY;
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
$phpFiles = [];
foreach ($rii as $f) if ($f->getExtension() === 'php') $phpFiles[] = $f->getPathname();
foreach ($phpFiles as $f) {
	exec(escapeshellarg($php) . ' -l ' . escapeshellarg($f) . ' 2>&1', $out, $code);
	if ($code !== 0) fail("php -l " . basename($f) . ": " . implode(' ', $out)); else ok('');
	$out = [];
	$scanPhrases(file_get_contents($f), basename($f));
}
$prefix = str_replace('/', '\\', $addonId);
$loadInChild = function ($class, $method = null) use ($php, $self, $root, $dir, $addonId) {
	$cmd = escapeshellarg($php) . ' ' . escapeshellarg($self) . ' --load-class ' . escapeshellarg($root) . ' ' . escapeshellarg($dir) . ' ' . escapeshellarg($addonId) . ' ' . escapeshellarg($class)
		. ($method !== null ? ' ' . escapeshellarg($method) : '') . ' 2>&1';
	$out = trim((string) shell_exec($cmd));
	if (substr($out, -6) === 'LOADED') { ok(''); return true; }
	$out = preg_replace('/\s+/', ' ', $out);
	fail($class . ($method !== null ? "::$method" : '') . ': ' . substr($out, 0, 300));
	return false;
};
foreach ($xml['class_extensions']->extension ?? [] as $ext) {
	$from = (string)$ext['from_class']; $to = (string)$ext['to_class'];
	if (!class_exists($from)) { fail("class extension from_class $from not found"); continue; }
	if ($loadInChild($to)) echo "ok    $to loads on top of $from\n";
}
foreach ($phpFiles as $f) {
	$rel = str_replace('\\', '/', substr($f, strlen($dir) + 1));
	if (strpos($rel, 'XF/') === 0 || strpos($rel, '_') === 0) continue; // extensions are loaded above
	$loadInChild($prefix . '\\' . str_replace(['/', '.php'], ['\\', ''], $rel));
}

// ---------- 5. Wiring ----------
$events = [];
foreach (simplexml_load_file($root . '/src/addons/XF/_data/code_events.xml')->event as $e) $events[(string)$e['event_id']] = true;
foreach ($xml['code_event_listeners']->listener ?? [] as $l) {
	if (!isset($events[(string)$l['event_id']])) fail("listener: event {$l['event_id']} does not exist");
	$loadInChild((string)$l['callback_class'], (string)$l['callback_method']);
}
foreach ($xml['routes']->route ?? [] as $r) {
	$class = \XF::stringToClass((string)$r['controller'], '%s\\' . ($r['route_type'] == 'admin' ? 'Admin' : 'Pub') . '\\Controller\\%s');
	$loadInChild($class);
}
foreach ($phpFiles as $f) {
	preg_match_all("/->view\(\s*'[^']*',\s*'([\w]+)'/", file_get_contents($f), $m);
	foreach ($m[1] as $t) if (!isset($ourTemplates["public:$t"]) && !isset($ourTemplates["admin:$t"])) fail(basename($f) . ": template $t not in templates.xml"); else ok('');
}
$json = json_decode(file_get_contents($dir . '/addon.json'), true);
$vid = $json['version_id'] ?? 0;
// version_id is abbccde: d (the tens digit) is 1 alpha, 3 beta, 5 RC, 7 stable, 9 patch
if (intdiv($vid, 10) % 10 < 7) fail("addon.json version_id $vid is a pre-release (stability digit " . (intdiv($vid, 10) % 10) . ")"); else ok('');

echo "\n$checks checks, $errors failures. PHP lint ran on PHP " . PHP_VERSION . ": also lint on the lowest PHP you support.\n";
exit($errors ? 1 : 0);
