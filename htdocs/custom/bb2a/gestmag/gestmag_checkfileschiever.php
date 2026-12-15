<?php
/* Copyright (C) 2017 		Laurent Destailleur  	<eldy@users.sourceforge.net>
 * Copyright (C) 2020-2025	Anthony Berton 			<anthony.berton@bb2a.fr>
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
 *   	\file       coefficient_card.php
 *		\ingroup    funding
 *		\brief      Page to create/edit/view coefficient
 */

//if (! defined('NOREQUIREDB'))              define('NOREQUIREDB','1');					// Do not create database handler $db
//if (! defined('NOREQUIREUSER'))            define('NOREQUIREUSER','1');				// Do not load object $user
//if (! defined('NOREQUIRESOC'))             define('NOREQUIRESOC','1');				// Do not load object $mysoc
//if (! defined('NOREQUIRETRAN'))            define('NOREQUIRETRAN','1');				// Do not load object $langs
//if (! defined('NOSCANGETFORINJECTION'))    define('NOSCANGETFORINJECTION','1');		// Do not check injection attack on GET parameters
//if (! defined('NOSCANPOSTFORINJECTION'))   define('NOSCANPOSTFORINJECTION','1');		// Do not check injection attack on POST parameters
//if (! defined('NOCSRFCHECK'))              define('NOCSRFCHECK','1');					// Do not check CSRF attack (test on referer + on token if option MAIN_SECURITY_CSRF_WITH_TOKEN is on).
//if (! defined('NOTOKENRENEWAL'))           define('NOTOKENRENEWAL','1');				// Do not roll the Anti CSRF token (used if MAIN_SECURITY_CSRF_WITH_TOKEN is on)
//if (! defined('NOSTYLECHECK'))             define('NOSTYLECHECK','1');				// Do not check style html tag into posted data
//if (! defined('NOREQUIREMENU'))            define('NOREQUIREMENU','1');				// If there is no need to load and show top and left menu
//if (! defined('NOREQUIREHTML'))            define('NOREQUIREHTML','1');				// If we don't need to load the html.form.class.php
//if (! defined('NOREQUIREAJAX'))            define('NOREQUIREAJAX','1');       	  	// Do not load ajax.lib.php library
//if (! defined("NOLOGIN"))                  define("NOLOGIN",'1');						// If this page is public (can be called outside logged session). This include the NOIPCHECK too.
//if (! defined('NOIPCHECK'))                define('NOIPCHECK','1');					// Do not check IP defined into conf $dolibarr_main_restrict_ip
//if (! defined("MAIN_LANG_DEFAULT"))        define('MAIN_LANG_DEFAULT','auto');					// Force lang to a particular value
//if (! defined("MAIN_AUTHENTICATION_MODE")) define('MAIN_AUTHENTICATION_MODE','aloginmodule');		// Force authentication handler
//if (! defined("NOREDIRECTBYMAINTOLOGIN"))  define('NOREDIRECTBYMAINTOLOGIN',1);		// The main.inc.php does not make a redirect if not logged, instead show simple error message
//if (! defined("FORCECSP"))                 define('FORCECSP','none');					// Disable all Content Security Policies


// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) { $i--; $j--; }
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) $res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) $res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) $res = @include "../main.inc.php";
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");
$title = 'Vérificateur de fichier Schiever';
$help_url = 'EN:Module_Funding_En|FR:Module_Funding_Fr';
llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-coefficient page-card');
print load_fiche_titre($title, '', 'fa-file infobox-contrat valignmiddle widthpictotitle pictotitle');

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Vérificateur de fichier Schiever</title>
<style>
  :root{
	--bg: #0f1720;
	--panel: #16212c;
	--panel-2: #1c2b38;
	--border: #2a3b4a;
	--text: #e6edf3;
	--text-dim: #8fa3b3;
	--accent: #4fb3a9;
	--accent-2: #e0a04a;
	--danger: #d9695f;
	--ok: #5fbf7a;
  }

  h1{ font-size: 24px; margin: 0 0 6px; font-weight: 600; }
  header p{ color: var(--text-dim); margin: 0; font-size: 14px; line-height: 1.5; }

  .panel{
	background: var(--panel);
	border: 1px solid var(--border);
	border-radius: 10px;
	padding: 22px;
	margin-bottom: 18px;
  }
  .panel h2{
	font-size: 13px;
	text-transform: uppercase;
	letter-spacing: 0.08em;
	color: var(--text-dim);
	margin: 0 0 16px;
	font-weight: 600;
  }

  .row{ display:flex; gap: 16px; flex-wrap: wrap; }
  .field{ flex: 1; min-width: 150px; }
  .field label{
	display:block; font-size: 12px; color: var(--text-dim); margin-bottom: 6px;
  }
  .field input[type=number], .field input[type=text]{
	width: 100%;
	background: #23303a;
	border: 1px solid var(--border);
	color: var(--text-dim);
	padding: 9px 10px;
	border-radius: 6px;
	font-size: 14px;
  }
  .field input:focus{ outline: none; border-color: var(--accent); color: var(--text); }
  .field input:hover{ color: var(--text); }
  .field input[readonly]{
	cursor: not-allowed;
	color: var(--text-dim);
  }
  .field input[readonly]:hover, .field input[readonly]:focus{
	border-color: var(--border);
	color: var(--text-dim);
  }
  .hint{ font-size: 11.5px; color: var(--text-dim); margin-top: 6px; }

  .dropzone{
	border: 1.5px dashed var(--border);
	border-radius: 10px;
	padding: 34px 20px;
	text-align: center;
	cursor: pointer;
	transition: border-color .15s, background .15s;
  }
  .dropzone:hover, .dropzone.drag{
	border-color: var(--accent);
	background: rgba(79,179,169,0.06);
  }
  .dropzone .name{color: var(--accent); margin-top: 8px; font-size: 13px; }
  .dropzone input{ display:none; }
  .dropzone .big{ font-size: 14px; color: var(--text); }
  .dropzone .small{ font-size: 12px; color: var(--text-dim); margin-top: 4px; }

  button.primary{
	background: var(--accent);
	color: #06231f;
	border: none;
	padding: 11px 22px;
	border-radius: 7px;
	font-weight: 600;
	font-size: 14px;
	cursor: pointer;
	margin-top: 16px;
  }
  button.primary:disabled{ opacity: .4; cursor: not-allowed; }
  button.primary:hover:not(:disabled){ filter: brightness(1.08); }

  button.secondary{
	background: transparent;
	color: var(--text);
	border: 1px solid var(--border);
	padding: 10px 18px;
	border-radius: 7px;
	font-size: 13.5px;
	cursor: pointer;
	margin-right: 10px;
	margin-top: 4px;
  }
  button.secondary:hover{ border-color: var(--accent); color: var(--accent); }

  .stats{ display:flex; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
  .stat{
	flex: 1; min-width: 130px;
	background: var(--panel-2);
	border: 1px solid var(--border);
	border-radius: 8px;
	padding: 14px 16px;
  }
  .stat .num{ font-size: 22px; font-weight: 600; }
  .stat .lbl{ font-size: 11.5px; color: var(--text-dim); margin-top: 2px; text-transform: uppercase; letter-spacing: .04em; }
  .stat.ok .num{ color: var(--ok); }
  .stat.bad .num{ color: var(--danger); }

  table{ width: 100%; border-collapse: collapse; font-size: 12.5px; }
  th, td{ padding: 7px 10px; }
  th{ color: var(--text-dim); font-weight: 500; text-transform: uppercase; font-size: 10.5px; letter-spacing: .05em; }
  td.seg{ color: var(--accent-2); }
  .tablewrap{ max-height: 320px; overflow-y: auto; border: 1px solid var(--border); border-radius: 8px; }
  .empty-msg{ color: var(--text-dim); font-size: 13px; padding: 14px; text-align:center; }

  .actions{ margin-top: 18px; }

  footer{ margin-top: 20px; color: var(--text-dim); font-size: 12px; text-align: center; }
</style>
</head>
<body>
<div class="wrap">

  <header>
	   <p>Suppression des TVA à 0 sur les fichiers Schiever avant de les envoyer dans le Cloud Devlyx.</p>
  </header>

  <div class="panel">
	<h2>1 — Correction TVA à 0</h2>
	<div class="row">
	  <div class="field">
		<label for="fieldIndex">Numéro du champ</label>
		<input type="number" id="fieldIndex" value="8" min="1" readonly>
	  </div>
	  <div class="field">
		<label for="separator">Séparateur</label>
		<input type="text" id="separator" value=";" readonly>
	  </div>
	  <div class="field" style="flex:2;">
		<label for="matchValue">Valeur déclenchant la suppression</label>
		<input type="text" id="matchValue" value="00" readonly>
	  </div>
	</div>
	<div class="hint">Champs comptés à partir de 1. La ligne est supprimée si le 8e champ est exactement égal à "00".</div>
  </div>

  <div class="panel">
	<h2>2 — Fichier</h2>
	<div class="dropzone" id="dropzone">
	  <div class="big">Cliquer pour choisir un fichier, ou le glisser ici</div>
	  <div class="small">Fichier .txt / .csv — champs séparés par ;</div>
	  <div class="name" id="fileName"></div>
	  <input type="file" id="fileInput" accept=".txt,.csv">
	</div>
	<button class="primary" id="processBtn" disabled>Analyser et filtrer</button>
  </div>

  <div class="panel" id="resultsPanel" style="display:none;">
	<h2>3 — Résultat</h2>
	<div class="stats">
	  <div class="stat"><div class="num" id="statTotal">0</div><div class="lbl">Lignes lues</div></div>
	  <div class="stat ok"><div class="num" id="statKept">0</div><div class="lbl">Lignes conservées</div></div>
	  <div class="stat bad"><div class="num" id="statRemoved">0</div><div class="lbl">Lignes supprimées</div></div>
	</div>

	<div class="actions">
	  <button class="secondary" id="downloadClean">⬇ Télécharger le fichier corrigé</button>
	  <button class="secondary" id="downloadRemoved">⬇ Télécharger le journal des lignes supprimées</button>
	</div>
  </div>

  <div class="panel" id="previewPanel" style="display:none;">
	<h2>Aperçu des lignes supprimées (premières 200)</h2>
	<div class="tablewrap">
	  <table>
		<thead><tr><th style="width:70px;">Ligne</th><th style="width:110px;">Code art.</th><th>Désignation</th></tr></thead>
		<tbody id="previewBody"></tbody>
	  </table>
	</div>
  </div>

  <footer>Tout le traitement se fait dans votre navigateur — le fichier n'est ni téléversé ni transmis.</footer>
</div>

<script>
let fileText = null;
let fileNameBase = "fichier";
let hasCRLF = true;

const dropzone = document.getElementById('dropzone');
const fileInput = document.getElementById('fileInput');
const fileNameEl = document.getElementById('fileName');
const processBtn = document.getElementById('processBtn');

dropzone.addEventListener('click', () => fileInput.click());
dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('drag'); });
dropzone.addEventListener('dragleave', () => dropzone.classList.remove('drag'));
dropzone.addEventListener('drop', e => {
  e.preventDefault();
  dropzone.classList.remove('drag');
  if (e.dataTransfer.files.length) loadFile(e.dataTransfer.files[0]);
});
fileInput.addEventListener('change', e => {
  if (e.target.files.length) loadFile(e.target.files[0]);
});

function loadFile(file){
  fileNameBase = file.name.replace(/\.[^.]+$/, '');
  const reader = new FileReader();
  reader.onload = () => {
	fileText = reader.result;
	hasCRLF = fileText.includes('\r\n');
	fileNameEl.textContent = file.name + " (" + fileText.length.toLocaleString('fr-FR') + " caractères)";
	processBtn.disabled = false;
  };
  reader.readAsText(file, 'UTF-8');
}

let lastCleanText = null;
let lastRemovedText = null;

document.getElementById('processBtn').addEventListener('click', () => {
  if (fileText === null) return;

  const lines = fileText.split(/\r\n|\n/);
  const kept = [];
  const removed = []; // {num, code, label}

  lines.forEach((line, idx) => {
	if (line === '' && idx === lines.length - 1) return;
	const lineNum = idx + 1;
	const fields = line.split(';');
	const field8 = fields[7] !== undefined ? fields[7].trim() : '';
	if (field8 === '00') {
	  removed.push({num: lineNum, code: fields[1] || '', label: fields[19] || ''});
	} else {
	  kept.push(line);
	}
  });

  document.getElementById('statTotal').textContent = (kept.length + removed.length).toLocaleString('fr-FR');
  document.getElementById('statKept').textContent = kept.length.toLocaleString('fr-FR');
  document.getElementById('statRemoved').textContent = removed.length.toLocaleString('fr-FR');
  document.getElementById('resultsPanel').style.display = 'block';

  const previewBody = document.getElementById('previewBody');
  previewBody.innerHTML = '';
  document.getElementById('previewPanel').style.display = 'block';
  if (removed.length === 0){
	previewBody.innerHTML = '<tr><td colspan="3" class="empty-msg">Aucune ligne supprimée — toutes les lignes sont conformes.</td></tr>';
  } else {
	removed.slice(0, 200).forEach(r => {
	  const tr = document.createElement('tr');
	  tr.innerHTML = '<td>' + r.num + '</td><td class="seg">' + r.code.replace(/</g,'&lt;') + '</td><td>' + r.label.replace(/</g,'&lt;') + '</td>';
	  previewBody.appendChild(tr);
	});
  }

  const eol = hasCRLF ? '\r\n' : '\n';
  lastCleanText = kept.join(eol) + (kept.length ? eol : '');

  lastRemovedText = 'Ligne\tCode article\tDésignation\r\n' +
	removed.map(r => r.num + '\t' + r.code + '\t' + r.label).join('\r\n');
});

function pad(n){ return String(n).padStart(2, '0'); }

function buildOutputName(){
  const now = new Date();
  const stamp = pad(now.getDate()) + pad(now.getMonth() + 1) + now.getFullYear() + '_' + pad(now.getHours()) + pad(now.getMinutes()) + pad(now.getSeconds());
  const datePattern = /_\d{8}_\d{6}$/;
  if (datePattern.test(fileNameBase)) {
	return fileNameBase.replace(datePattern, '_' + stamp) + '.txt';
  }
  return fileNameBase + '_' + stamp + '.txt';
}

document.getElementById('downloadClean').addEventListener('click', () => {
  if (lastCleanText === null) return;
  const blob = new Blob([lastCleanText], {type: 'text/plain;charset=utf-8'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = buildOutputName();
  a.click();
});

document.getElementById('downloadRemoved').addEventListener('click', () => {
  if (lastRemovedText === null) return;
  const blob = new Blob([lastRemovedText], {type: 'text/plain;charset=utf-8'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = fileNameBase + '_LIGNES_SUPPRIMEES.txt';
  a.click();
});
</script>
</body>
</html>
