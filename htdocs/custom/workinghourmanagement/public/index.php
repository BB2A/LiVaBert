<?php
/* Copyright (C) 2016-2021	Laurent Destailleur		<eldy@users.sourceforge.net>
 * Copyright (C) 2024       Frédéric France         <frederic.france@free.fr>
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
 *	\file       htdocs/public/notice.php
 *	\brief      Dolibarr public page to show a notice.
 *              Default notice is a message to say network connection is off. Some parameters can be used to show another message:
 *              /public/notice.php?lang=xx_XX&transkey=translation_key  		(key must be inside file main.lang, error.lang or other.lang)
 *              /public/notice.php?transphrase=sentence_to_show
 */

if (!defined('NOLOGIN')) {
	define("NOLOGIN", 1); // This means this output page does not require to be logged.
}
if (!defined('NOCSRFCHECK')) {
	define("NOCSRFCHECK", 1); // We accept to go on this page from external web site.
}
if (!defined('NOIPCHECK')) {
	define('NOIPCHECK', '1'); // Do not check IP defined into conf $dolibarr_main_restrict_ip
}
if (!defined('NOSESSION')) {
	define('NOSESSION', '1');
}
if (!defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', '1');
}

// Load Dolibarr environment
$res = 0;
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}
/**
 * @var DoliDB $db
 * @var Translate $langs
 */

// Security check
if (empty($conf->workinghourmanagement->enabled)) {
	httponly_accessforbidden('Module Workinghourmanagement not enabled');
}

// Load translation files required by the page
$langs->loadLangs(array("workinghourmanagement@workinghourmanagement", "companies"));

/**
 * View
 */

// Show page
$conf->dol_hide_topmenu = 1;
$conf->dol_hide_leftmenu = 1;

// Load company lib for htmlPrintOnlineHeader and htmlPrintOnlineFooter
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';

$title = $langs->trans("TimeClock");

$replacemainarea = (empty($conf->dol_hide_leftmenu) ? '<div>' : '').'<div>';
llxHeader('', $title, '', '', 0, 0, '', ['/workinghourmanagement/public/style.css'], '', '', $replacemainarea, 1);

// Show company logo with Dolibarr framework
htmlPrintOnlineHeader($mysoc, $langs, 1);

print '<div class="center">';
print '<form id="workinghourform" class="center" name="workinghourform" action="'.$_SERVER["PHP_SELF"].'" method="POST">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="dovalidate">';
print '<table id="dolpublictable" summary="Numeric keypad" class="center">';

// Title with Dolibarr framework
print '<tr><td align="center">';
print load_fiche_titre($title, '', 'object_fa-user-clock');
print '</td></tr>';

// Numeric keypad
print '<tr><td align="center">';
print '<div class="numpad-container">';
print '<div class="password-container">';
print '<input type="password" id="numpad-display" class="flat input-icon-password minwidth150 input-nobottom numpad-display" autocomplete="new-password">';
print '<spam id="togglepassword" onclick="togglePasswordVisibility()" tabindex="-1">'.img_picto($langs->trans("Show"), 'eye', 'class="pictofixedwidth"').'</spam>';
print '</div>';
print '<div class="numpad-grid">';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'7\')">7</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'8\')">8</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'9\')">9</button>';
print '<button type="button" class="numpad-btn numpad-btn-action" onclick="clearDisplay()">C</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'4\')">4</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'5\')">5</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'6\')">6</button>';
print '<button type="button" class="numpad-btn numpad-btn-action" onclick="backspace()">⌫</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'1\')">1</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'2\')">2</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'3\')">3</button>';
print '<button type="button" class="numpad-btn numpad-btn-enter" onclick="submitValue()">✓</button>';
print '<button type="button" class="numpad-btn numpad-btn-zero" onclick="appendToDisplay(\'0\')">0</button>';
print '<button type="button" class="numpad-btn" onclick="appendToDisplay(\'\.\')">.</button>';
print '</div>';
print '</div>';
print '</td></tr>';

print '</table>';
print '</form>';

print '<script>';
print 'function appendToDisplay(value) {';
print '    document.getElementById("numpad-display").value += value;';
print '}';
print 'function clearDisplay() {';
print '    document.getElementById("numpad-display").value = "";';
print '}';
print 'function backspace() {';
print '    let display = document.getElementById("numpad-display");';
print '    display.value = display.value.slice(0, -1);';
print '}';
print 'function togglePasswordVisibility() {';
print '    let input = document.getElementById("numpad-display");';
print '    let btn = event.target;';
print '    if (input.type === "password") {';
print '        input.type = "text";';
print '        input.classList.remove("input-icon-password");';
print '        input.classList.add("input-icon-user");';
print '        btn.innerHTML = \'<i class="fa fa-eye-slash"></i>\';';
print '        btn.title = "'.$langs->trans("Hide").'";';
print '    } else {';
print '        input.type = "password";';
print '        input.classList.remove("input-icon-user");';
print '        input.classList.add("input-icon-password");';
print '        btn.innerHTML = \'<i class="fa fa-eye"></i>\';';
print '        btn.title = "'.$langs->trans("Show").'";';
print '    }';
print '}';
print 'function submitValue() {';
print '    let value = document.getElementById("numpad-display").value;';
print '    if (value) {';
print '        alert("Valeur soumise: " + value);';
print '    }';
print '}';
print '</script>';

htmlPrintOnlineFooter($mysoc, $langs);
llxFooter('', 'public');
$db->close();
