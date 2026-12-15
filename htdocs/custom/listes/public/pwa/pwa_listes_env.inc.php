<?php
/* Copyright (C) 2026\t\tAnthony BERTON\t\t\t<anthony.berton@bb2a.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file\t\tpublic/pwa/pwa_listes_env.inc.php
 * \ingroup\tlistes
 * \brief\t\tBootstrap for the Listes PWA pages: load Dolibarr main.inc.php then
 *\t\t\t\tload the PWA module environment (pwa_env, session, menu libs).
 *
 * This bootstrap is independent of whether the modules are installed in
 * htdocs/<module> or htdocs/custom/<module>: main.inc.php is resolved with the
 * standard Dolibarr mechanism, and the PWA libraries are loaded afterwards
 * with dol_buildpath().
 */

// First load main.inc.php using the standard Dolibarr resolution (works for
// htdocs/listes and htdocs/custom/listes alike).
$res = 0;
if (! $res && ! empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
	$res = @include $_SERVER['CONTEXT_DOCUMENT_ROOT'].'/main.inc.php';
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1)).'/main.inc.php')) {
	$res = @include substr($tmp, 0, ($i + 1)).'/main.inc.php';
}
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1))).'/main.inc.php')) {
	$res = @include dirname(substr($tmp, 0, ($i + 1))).'/main.inc.php';
}
if (! $res && file_exists('../main.inc.php')) {
	$res = @include '../main.inc.php';
}
if (! $res && file_exists('../../main.inc.php')) {
	$res = @include '../../main.inc.php';
}
if (! $res && file_exists('../../../main.inc.php')) {
	$res = @include '../../../main.inc.php';
}
if (! $res) {
	http_response_code(500);
	die('Include of main fails');
}

// Now load the PWA module environment (pwa_env.inc.php is a no-op for the
// main.inc.php load since DOL_DOCUMENT_ROOT is already defined).
$pwa_env = dol_buildpath('/pwa/public/pwa_env.inc.php', 0);
if (! $pwa_env || ! file_exists($pwa_env)) {
	http_response_code(500);
	die('PWA module environment not found (pwa module must be enabled).');
}
require_once $pwa_env;

require_once DOL_DOCUMENT_ROOT.'/pwa/public/pwa_session.lib.php';
require_once DOL_DOCUMENT_ROOT.'/pwa/public/pwa_menu.lib.php';
