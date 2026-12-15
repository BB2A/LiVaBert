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
 * \file\t\tpublic/pwa/pwa_listes.lib.php
 * \ingroup\tlistes
 * \brief\t\tShared helpers for the Listes PWA pages (cards grid + add modal).
 *
 * This library depends on the PWA module (pwa_env.inc.php, pwa_session.lib.php,
 * pwa_menu.lib.php). Each Listes object page builds a small config array and
 * calls pwaListesRenderPage(), so the 4 objects share the same nice UI and the
 * same permission rules (read / write / delete) as the native web pages.
 */

/**
 * Bootstrap a Listes PWA page: load the PWA environment, enforce the PWA
 * session, return the current Dolibarr user and guard access to the Listes
 * module. Redirects to the PWA login on failure.
 *
 * @param\tDoliDB\t$db\t\tDatabase handler
 * @return\tUser\t\t\tCurrent Dolibarr user (with rights loaded)
 */
function pwaListesBootstrap($db)
{
	if (GETPOST('pwa', 'int') <= 0 && GETPOST('pwa', 'alpha') === '') {
		header('Location: '.dol_buildpath('/pwa/public/login.php', 1).'?pwa=1');
		exit;
	}
	if (!pwaIsLogged()) {
		header('Location: '.dol_buildpath('/pwa/public/login.php', 1).'?pwa=1&error=session_expired');
		exit;
	}

	$user = pwaCurrentUser($db);
	if ($user === null) {
		pwaLogout();
		header('Location: '.dol_buildpath('/pwa/public/login.php', 1).'?pwa=1&error=session_expired');
		exit;
	}

	// The PWA module must be enabled (internal users only).
	pwaGuard($user, 'listes');

	return $user;
}

/**
 * Determine the GETPOST sanitizing rule for a field type.
 *
 * @param\tstring\t$type\tDolibarr field type (varchar, integer, html, date, ...)
 * @return\tstring
 */
function pwaListesGetInputRule($type)
{
	if (strpos((string) $type, 'html') === 0) {
		return 'restricthtml';
	}
	if (strpos((string) $type, 'integer') === 0) {
		return 'int';
	}
	if (strpos((string) $type, 'real') === 0) {
		return 'float';
	}
	if (strpos((string) $type, 'date') === 0) {
		return 'alpha';
	}
	if (strpos((string) $type, 'boolean') === 0) {
		return 'int';
	}
	return 'alphanohtml';
}

/**
 * Populate a Listes object from the POST data, using its $fields definition.
 * Only the fields listed in $whitelist are taken from the POST, so each page
 * controls exactly which fields the PWA form may set (security: same write
 * permission as the web, no mass assignment of internal fields).
 *
 * @param\tCommonObject\t$object\t\tThe object to fill (already instantiated)
 * @param\tarray\t\t$whitelist\tList of field names allowed from the POST
 * @return\tvoid
 */
function pwaListesFillFromPost($object, $whitelist)
{
	foreach ($whitelist as $field) {
		if (!isset($object->fields[$field])) {
			continue;
		}
		$type = $object->fields[$field]['type'];
		$rule = pwaListesGetInputRule($type);

		if (strpos($type, 'boolean') === 0) {
			// Checkbox: present => 1, absent => 0.
			$object->$field = GETPOSTISSET($field) ? 1 : 0;
			continue;
		}

		if (!GETPOSTISSET($field)) {
			continue;
		}

		$value = GETPOST($field, $rule);
		if (strpos($type, 'date') === 0 && $value !== '') {
			$object->$field = dol_stringtotime($value, 0);
		} else {
			$object->$field = $value;
		}
	}
}

/**
 * Handle the "add" POST action for a Listes object: fill the object from the
 * POST, validate the write permission, call create() and redirect on success.
 *
 * @param\tCommonObject\t$object\t\tThe object to create (already instantiated)
 * @param\tUser\t\t$user\t\tCurrent user (must have the write right)
 * @param\tarray\t\t$whitelist\tFields allowed from the POST
 * @param\tstring\t$right_subobject\tSubobject key for rights (e.g. 'identifiants')
 * @return\tarray{0:bool,1:string}\tarray(success, error_message)
 */
function pwaListesHandleCreate($object, $user, $whitelist, $right_subobject)
{
	global $langs;

	$can_create = $user->hasRight('listes', $right_subobject, 'write');
	if (!$can_create) {
		return array(false, $langs->trans('PwaListesErrorPermission'));
	}

	pwaListesFillFromPost($object, $whitelist);

	$result = $object->create($user);
	if ($result > 0) {
		return array(true, '');
	}

	$msg = $object->error ? $langs->trans($object->error) : $langs->trans('PwaListesErrorCreate');
	if (!empty($object->errors) && is_array($object->errors)) {
		$msg = implode(', ', array_map(array($langs, 'trans'), $object->errors));
	}
	return array(false, $msg);
}

/**
 * Build a SELECT options string from a field arrayofkeyval definition.
 *
 * @param\tarray\t$arrayofkeyval\tkey => label map
 * @param\tmixed\t$selected\tCurrently selected key
 * @return\tstring
 */
function pwaListesOptions($arrayofkeyval, $selected)
{
	$out = '';
	if (!is_array($arrayofkeyval) || empty($arrayofkeyval)) {
		return $out;
	}
	foreach ($arrayofkeyval as $key => $label) {
		$sel = ((string) $key === (string) $selected) ? ' selected' : '';
		$out .= '<option value="'.htmlspecialchars($key).'"'.$sel.'>'.htmlspecialchars($label).'</option>'."\n";
	}
	return $out;
}

/**
 * Parse a Dolibarr foreign-key field type ("integer:Class:path") and return
 * an array of select options fetched from the database. Only Societe (third
 * parties) and User are supported, which covers the Listes module fields.
 *
 * @param	string	$type	Field type string (e.g. "integer:Societe:societe/class/societe.class.php:1:...")
 * @param	DoliDB	$db	Database handler
 * @return	array	key => label map (empty on failure / unsupported)
 */
function pwaListesForeignKeyOptions($type, $db)
{
	$parts = explode(':', (string) $type);
	$class = isset($parts[1]) ? $parts[1] : '';
	$options = array();

	if ($class === 'Societe') {
		$sql = "SELECT rowid, nom FROM ".MAIN_DB_PREFIX."societe";
		$sql .= " WHERE entity IN (".getEntity('societe').")";
		$sql .= " AND status = 1";
		$sql .= " ORDER BY nom ASC";
		$sql .= $db->plimit(300, 0);
	} elseif ($class === 'User') {
		$sql = "SELECT rowid, lastname, firstname, login FROM ".MAIN_DB_PREFIX."user";
		$sql .= " WHERE statut = 1";
		$sql .= " AND entity IN (".getEntity('user').")";
		$sql .= " ORDER BY lastname ASC";
		$sql .= $db->plimit(300, 0);
	} elseif ($class === 'entrepot') {
		$sql = "SELECT rowid, ref, label FROM ".MAIN_DB_PREFIX."entrepot";
		$sql .= " WHERE entity IN (".getEntity('stock').")";
		$sql .= " AND statut = 1";
		$sql .= " ORDER BY ref ASC";
		$sql .= $db->plimit(300, 0);
	} elseif ($class === 'product') {
		$sql = "SELECT rowid, ref, label FROM ".MAIN_DB_PREFIX."product";
		$sql .= " WHERE entity IN (".getEntity('product').")";
		$sql .= " AND tosell = 1";
		$sql .= " ORDER BY ref ASC";
		$sql .= $db->plimit(300, 0);
	} else {
		return $options;
	}

	$resql = $db->query($sql);
	if (!$resql) {
		return $options;
	}
	while ($obj = $db->fetch_object($resql)) {
		if ($class === 'Societe') {
			$options[(int) $obj->rowid] = $obj->nom;
		} elseif ($class === 'User') {
			$name = trim($obj->lastname.' '.$obj->firstname);
			if ($name === '') {
				$name = $obj->login;
			}
			$options[(int) $obj->rowid] = $name;
		} elseif ($class === 'entrepot') {
			$options[(int) $obj->rowid] = $obj->ref.(!empty($obj->label) ? ' - '.$obj->label : '');
		} elseif ($class === 'product') {
			$options[(int) $obj->rowid] = $obj->ref.(!empty($obj->label) ? ' - '.$obj->label : '');
		}
	}
	$db->free($resql);
	return $options;
}

/**
 * Render a single form field inside the add modal, based on the object field
 * definition. Text, password, date, select (arrayofkeyval) and textarea (html)
 * are supported.
 *
 * @param\tstring\t\t$field\tField name
 * @param\tarray\t\t$def\tField definition (type, label, arrayofkeyval, ...)
 * @param\tCommonObject\t$object\tObject (for current values / defaults)
 * @return\tstring
 */
function pwaListesFormField($field, $def, $object)
{
	global $langs, $db;

	$label = isset($def['label']) ? $langs->trans($def['label']) : ucfirst($field);
	$type = isset($def['type']) ? $def['type'] : 'varchar';
	$required = (isset($def['notnull']) && $def['notnull'] == 1) ? ' required' : '';
	$help = '';
	if (!empty($def['help'])) {
		$help = ' title="'.htmlspecialchars($langs->trans($def['help'])).'"';
	}

	$cur = isset($object->$field) ? $object->$field : (isset($def['default']) ? $def['default'] : '');
	if (is_array($def['arrayofkeyval']) && count($def['arrayofkeyval']) > 0 && empty($cur)) {
		$cur = isset($def['default']) ? $def['default'] : '';
	}

	// Resolve select options: explicit arrayofkeyval, or a foreign key
	// (integer:Societe / integer:User) fetched from the database.
	$selectoptions = null;
	if (is_array($def['arrayofkeyval']) && count($def['arrayofkeyval']) > 0) {
		$selectoptions = $def['arrayofkeyval'];
	} elseif (strpos($type, 'integer:Societe:') === 0 || strpos($type, 'integer:User:') === 0
		|| strpos($type, 'integer:entrepot:') === 0 || strpos($type, 'integer:product:') === 0
	) {
		$selectoptions = pwaListesForeignKeyOptions($type, $db);
	}

	$out = '<div class="pwa-form-group">'."\n";
	$out .= '<label class="pwa-form-label" for="pwa_'.$field.'"'.$help.'>'.htmlspecialchars($label).'</label>'."\n";

	if (is_array($selectoptions) && count($selectoptions) > 0) {
		$out .= '<select name="'.$field.'" id="pwa_'.$field.'" class="pwa-form-control"'.$required.'>'."\n";
		$out .= pwaListesOptions($selectoptions, $cur);
		$out .= '</select>'."\n";
	} elseif (strpos($type, 'html') === 0) {
		$out .= '<textarea name="'.$field.'" id="pwa_'.$field.'" class="pwa-form-control" rows="3">'.htmlspecialchars($cur).'</textarea>'."\n";
	} elseif (strpos($type, 'date') === 0) {
		$val = $cur ? dol_print_date($cur, '%Y-%m-%d') : '';
		$out .= '<input type="date" name="'.$field.'" id="pwa_'.$field.'" class="pwa-form-control" value="'.htmlspecialchars($val).'"'.$required.'>'."\n";
	} elseif ($field === 'password') {
		$out .= '<input type="text" name="'.$field.'" id="pwa_'.$field.'" class="pwa-form-control" value="'.htmlspecialchars($cur).'" autocomplete="off"'.$required.'>'."\n";
	} elseif (strpos($type, 'boolean') === 0) {
		$checked = !empty($cur) ? ' checked' : '';
		$out .= '<input type="checkbox" name="'.$field.'" id="pwa_'.$field.'" value="1"'.$checked.' style="width:18px;height:18px;vertical-align:middle;">'."\n";
	} else {
		$out .= '<input type="text" name="'.$field.'" id="pwa_'.$field.'" class="pwa-form-control" value="'.htmlspecialchars($cur).'"'.$required.'>'."\n";
	}

	$out .= '</div>'."\n";
	return $out;
}

/**
 * Render a full Listes PWA page: hero header, search, nice cards grid, and an
 * add modal (when the user has the write right). Uses the same permission
 * rules (read / write / delete) as the native web pages.
 *
 * The $config array describes the object:
 *  - object:        CommonObject instance (with fields populated for forms)
 *  - active_section: menu active key (e.g. 'listes_identifiants')
 *  - title_key:     translation key for the page title
 *  - subtitle_key:  translation key for the subtitle
 *  - card_url:      base native card URL (e.g. '/listes/identifiants_card.php')
 *  - gradient:      [from,to] hex colors for the hero
 *  - icon:          FontAwesome icon class for the page
 *  - rows:          array of fetched rows to display (objects with properties)
 *  - card_fields:   list of [field, icon] pairs shown in each card meta
 *  - badge_field:   field used as the main card title (default 'ref')
 *  - title_field:   field used as the secondary card line (default '')
 *  - empty_key:     translation key for the empty state
 *  - add_key:       translation key for the add button
 *  - add_title_key: translation key for the add modal title
 *  - form_fields:   list of field names shown in the add modal
 *  - right_subobject: subobject key for rights (e.g. 'identifiants')
 *
 * @param\tarray\t$config\tPage configuration
 * @param\tUser\t$user\tCurrent user
 * @param\tstring\t$create_error\tError message to show in the modal (or '')
 * @param\tbool\t$created_notice\tWhether the object was just created
 * @return\tvoid
 */
function pwaListesRenderPage($config, $user, $create_error = '', $created_notice = false)
{
	global $langs, $db;

	$object = $config['object'];
	$active = $config['active_section'];
	$title_key = $config['title_key'];
	$subtitle_key = $config['subtitle_key'];
	$card_url = $config['card_url'];
	$grad = $config['gradient'];
	$icon = $config['icon'];
	$rows = $config['rows'];
	$card_fields = $config['card_fields'];
	$badge_field = isset($config['badge_field']) ? $config['badge_field'] : 'ref';
	$title_field = isset($config['title_field']) ? $config['title_field'] : '';
	$empty_key = $config['empty_key'];
	$add_key = $config['add_key'];
	$add_title_key = $config['add_title_key'];
	$form_fields = $config['form_fields'];
	$right_subobject = $config['right_subobject'];

	$can_create = $user->hasRight('listes', $right_subobject, 'write');
	$total = count($rows);

	$permissions = pwaGetMenuPermissions($user);

	header('Cache-Control: no-store, no-cache, must-revalidate');
	header('Content-Type: text/html; charset=UTF-8');

	$css = array(
		'.content-area { padding-bottom: 70px; min-height: 100vh; }',
		'.l-hero { background: linear-gradient(135deg, '.$grad[0].', '.$grad[1].'); color: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 6px 20px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 16px; }',
		'.l-hero-icon { width: 56px; height: 56px; border-radius: 14px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 26px; flex-shrink: 0; }',
		'.l-hero-title { font-size: 24px; font-weight: 700; margin: 0; }',
		'.l-hero-sub { opacity: 0.9; font-size: 13px; margin-top: 3px; }',
		'.l-hero-count { margin-left: auto; background: rgba(255,255,255,0.18); border-radius: 10px; padding: 8px 16px; text-align: center; }',
		'.l-hero-count-value { font-size: 22px; font-weight: 700; line-height: 1; }',
		'.l-hero-count-label { font-size: 11px; opacity: 0.9; text-transform: uppercase; letter-spacing: 0.5px; }',
		'.l-search { position: relative; margin-bottom: 16px; }',
		'.l-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d; }',
		'.l-search input { width: 100%; padding: 10px 12px 10px 36px; border: 1px solid #ced4da; border-radius: 20px; font-size: 14px; box-sizing: border-box; }',
		'.l-search input:focus { outline: none; border-color: '.$grad[0].'; box-shadow: 0 0 0 3px rgba(0,0,0,0.06); }',
		'.l-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }',
		'.l-card { background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; transition: transform 0.2s, box-shadow 0.2s; cursor: pointer; display: flex; flex-direction: column; }',
		'.l-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,0.12); }',
		'.l-card-top { padding: 16px; border-bottom: 1px solid #f1f3f5; }',
		'.l-card-badge { font-size: 11px; font-weight: 700; color: white; text-transform: uppercase; letter-spacing: 0.3px; padding: 3px 8px; border-radius: 10px; display: inline-block; margin-bottom: 8px; background: '.$grad[0].'; }',
		'.l-card-title { font-size: 16px; font-weight: 600; color: #212529; margin: 0; }',
		'.l-card-sub { font-size: 13px; color: #6c757d; margin-top: 3px; }',
		'.l-card-meta { padding: 12px 16px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; color: #495057; flex: 1; }',
		'.l-meta-row { display: flex; align-items: center; gap: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }',
		'.l-meta-row i { width: 16px; color: #6c757d; flex-shrink: 0; }',
		'.l-meta-row span { overflow: hidden; text-overflow: ellipsis; }',
		'.l-card-footer { padding: 10px 16px; border-top: 1px solid #f1f3f5; margin-top: auto; }',
		'.l-card-footer a { padding: 5px 12px; font-size: 12px; border-radius: 6px; }',
		'.no-l { text-align: center; padding: 50px 20px; color: #6c757d; }',
		'.no-l i { font-size: 48px; opacity: 0.3; margin-bottom: 12px; display: block; }',
		'.l-add { position: fixed; bottom: 80px; right: 20px; background: '.$grad[0].'; color: white; width: 56px; height: 56px; border-radius: 50%; border: none; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.25); font-size: 24px; z-index: 1001; }',
		'.l-add:hover { filter: brightness(1.1); }',
		'.pwa-modal-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center; }',
		'.pwa-modal-overlay.open { display: flex; }',
		'.pwa-modal { background: white; border-radius: 8px; box-shadow: 0 8px 30px rgba(0,0,0,0.2); width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; }',
		'.pwa-modal-header { padding: 15px 20px; border-bottom: 1px solid #e9ecef; display: flex; justify-content: space-between; align-items: center; }',
		'.pwa-modal-header h3 { margin: 0; font-size: 18px; color: #212529; }',
		'.pwa-modal-close { background: none; border: none; font-size: 24px; color: #6c757d; cursor: pointer; padding: 0 5px; line-height: 1; }',
		'.pwa-modal-body { padding: 20px; }',
		'.pwa-form-group { margin-bottom: 15px; }',
		'.pwa-form-label { display: block; margin-bottom: 5px; font-weight: 500; color: #495057; }',
		'.pwa-form-control { width: 100%; padding: 8px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; box-sizing: border-box; }',
		'.pwa-modal-footer { padding: 15px 20px; border-top: 1px solid #e9ecef; display: flex; justify-content: flex-end; gap: 10px; }',
		'.pwa-notice { margin-bottom: 15px; padding: 10px 15px; border-radius: 4px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }',
		'.pwa-error { margin-bottom: 15px; padding: 10px 15px; border-radius: 4px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }',
	);

	pwaRenderPageHeader($langs->trans($title_key), '', $css);

	print '<div class="content-area">'."\n";
	print '<div class="container">'."\n";

	// Hero.
	print '<div class="l-hero">'."\n";
	print '<div class="l-hero-icon"><i class="fas '.$icon.'"></i></div>'."\n";
	print '<div>'."\n";
	print '<h1 class="l-hero-title">'.htmlspecialchars($langs->trans($title_key)).'</h1>'."\n";
	print '<div class="l-hero-sub">'.htmlspecialchars($langs->trans($subtitle_key)).'</div>'."\n";
	print '</div>'."\n";
	print '<div class="l-hero-count"><div class="l-hero-count-value">'.$total.'</div><div class="l-hero-count-label">'.htmlspecialchars($langs->trans('PwaListesCount')).'</div></div>'."\n";
	print '</div>'."\n";

	// Search (client-side filter on card text).
	print '<div class="l-search">'."\n";
	print '<i class="fas fa-search"></i>'."\n";
	print '<input type="text" id="l-search-input" oninput="lFilterCards(this.value)" placeholder="'.htmlspecialchars($langs->trans('PwaListesSearchPlaceholder')).'">'."\n";
	print '</div>'."\n";

	// Cards grid.
	if (empty($rows)) {
		print '<div class="no-l">'."\n";
		print '<i class="fas '.$icon.'"></i>'."\n";
		print '<p>'.htmlspecialchars($langs->trans($empty_key)).'</p>'."\n";
		print '</div>'."\n";
	} else {
		print '<div class="l-grid" id="l-grid">'."\n";
		foreach ($rows as $row) {
			$id = isset($row->rowid) ? (int) $row->rowid : 0;
			$badge = isset($row->$badge_field) ? htmlspecialchars($row->$badge_field) : '';
			$title = ($title_field !== '' && isset($row->$title_field)) ? htmlspecialchars($row->$title_field) : '';
			$url = dol_buildpath($card_url, 1).'?id='.$id.'&pwa=1';

			print '<div class="l-card" onclick="window.location.href=\''.htmlspecialchars($url).'\'">'."\n";
			print '<div class="l-card-top">'."\n";
			if ($badge !== '') {
				print '<span class="l-card-badge">'.$badge.'</span><br>'."\n";
			}
			print '<div class="l-card-title">'.($title !== '' ? $title : $badge).'</div>'."\n";
			print '</div>'."\n";

			print '<div class="l-card-meta">'."\n";
			foreach ($card_fields as $meta) {
				$f = $meta[0];
				$ic = $meta[1];
				$val = isset($row->$f) ? $row->$f : '';
				if ($val === '' || $val === null) {
					continue;
				}
				print '<div class="l-meta-row"><i class="fas '.$ic.'"></i><span>'.htmlspecialchars($val).'</span></div>'."\n";
			}
			print '</div>'."\n";

			print '<div class="l-card-footer"><a class="btn btn-primary" href="'.htmlspecialchars($url).'">'.htmlspecialchars($langs->trans('PwaView')).'</a></div>'."\n";
			print '</div>'."\n";
		}
		print '</div>'."\n";
	}

	// Floating add button + modal.
	if ($can_create) {
		print '<button class="l-add" title="'.htmlspecialchars($langs->trans($add_key)).'" onclick="document.getElementById(\'pwa-listes-modal\').classList.add(\'open\')"><i class="fas fa-plus"></i></button>'."\n";
	}

	print '</div>'."\n";
	print '</div>'."\n";

	if ($can_create) {
		print '<div id="pwa-listes-modal" class="pwa-modal-overlay">'."\n";
		print '<div class="pwa-modal">'."\n";
		print '<div class="pwa-modal-header">'."\n";
		print '<h3><i class="fas '.$icon.'"></i> '.htmlspecialchars($langs->trans($add_title_key)).'</h3>'."\n";
		print '<button type="button" class="pwa-modal-close" onclick="document.getElementById(\'pwa-listes-modal\').classList.remove(\'open\')">&times;</button>'."\n";
		print '</div>'."\n";
		print '<div class="pwa-modal-body">'."\n";

		if ($created_notice) {
			print '<div class="pwa-notice">'.htmlspecialchars($langs->trans('PwaListesCreated')).'</div>'."\n";
		}
		if ($create_error !== '') {
			print '<div class="pwa-error">'.htmlspecialchars($create_error).'</div>'."\n";
		}

		print '<form method="POST" action="'.htmlspecialchars($_SERVER['PHP_SELF']).'?pwa=1" autocomplete="off">'."\n";
		print '<input type="hidden" name="pwa" value="1">'."\n";
		print '<input type="hidden" name="token" value="'.newToken().'">'."\n";
		print '<input type="hidden" name="action" value="add">'."\n";

		foreach ($form_fields as $field) {
			if (!isset($object->fields[$field])) {
				continue;
			}
			print pwaListesFormField($field, $object->fields[$field], $object);
		}

		print '<div class="pwa-modal-footer">'."\n";
		print '<button type="button" class="btn btn-secondary" onclick="document.getElementById(\'pwa-listes-modal\').classList.remove(\'open\')">'.htmlspecialchars($langs->trans('Cancel')).'</button>'."\n";
		print '<button type="submit" class="btn btn-primary">'.htmlspecialchars($langs->trans('PwaListesSubmit')).'</button>'."\n";
		print '</div>'."\n";
		print '</form>'."\n";

		print '</div>'."\n"; // body
		print '</div>'."\n"; // modal
		print '</div>'."\n"; // overlay
	}

	// Client-side card filter.
	print '<script>
	function lFilterCards(q) {
		q = (q || "").toLowerCase().trim();
		var cards = document.querySelectorAll("#l-grid .l-card");
		cards.forEach(function(c) {
			var text = c.textContent.toLowerCase();
			c.style.display = (!q || text.indexOf(q) !== -1) ? "" : "none";
		});
	}
	</script>'."\n";

	print pwaRenderMenu($permissions, $active, $user);
	pwaRenderPageFooter();
}
