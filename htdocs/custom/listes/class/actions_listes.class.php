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
 * \file\t\tclass/actions_listes.class.php
 * \ingroup\tlistes
 * \brief\t\tHook handlers for the Listes module.
 *
 * This class registers the Listes objects (identifiants, domiciliations,
 * logiciels, spareparts) into the PWA bottom menu through the 'pwa_menu'
 * hook context exposed by the PWA module. The same permission rules and the
 * same activation flags as the native web tabs are applied, so the PWA gives
 * access exactly like the web interface.
 */

/**
 * Class of hook handlers for the Listes module.
 */
class ActionsListes
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * Constructor.
	 *
	 * @param\tDoliDB\t$db\tDatabase handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Add the Listes object permissions into the PWA menu permission map.
	 * Called by the PWA module through the 'pwa_menu' hook context.
	 *
	 * Each entry follows the same activation flag + read permission as the
	 * native web tab declared in modListes::tabs / modListes::menu, so the
	 * PWA respects the exact same access rules as the web.
	 *
	 * @param\tarray\t\t$parameters\tHook parameters ('permissions', 'user')
	 * @param\tCommonObject\t$object\t\tCurrent object (unused)
	 * @param\tstring\t\t$action\t\tCurrent action (unused)
	 * @param\tHookManager\t$hookmanager\tHook manager
	 * @return\tint\t\t\t\t\t0 (always, results pushed in resArray)
	 */
	public function pwaGetMenuPermissions($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		if (empty($parameters['context']) || strpos($parameters['context'], 'pwa_menu') === false) {
			return 0;
		}

		// Use the user passed by the PWA when available, fallback to global.
		$fuser = isset($parameters['user']) ? $parameters['user'] : $user;

		$perms = array();

		if (getDolGlobalInt('LISTS_IDENTIFIERS_ENABLE') && $fuser->hasRight('listes', 'identifiants', 'read')) {
			$perms['listes_identifiants'] = true;
		}
		if (getDolGlobalInt('LISTS_DOMICILIATIONS_ENABLE') && $fuser->hasRight('listes', 'domiciliations', 'read')) {
			$perms['listes_domiciliations'] = true;
		}
		if (getDolGlobalInt('LISTS_SOFTWARES_ENABLE') && $fuser->hasRight('listes', 'softwares', 'read')) {
			$perms['listes_logiciels'] = true;
		}
		if (getDolGlobalInt('LISTS_SPAREPARTS_ENABLE') && $fuser->hasRight('listes', 'spareparts', 'read')) {
			$perms['listes_spareparts'] = true;
		}

		$this->results = $perms;
		return 0;
	}

	/**
	 * Add the Listes object menu entries into the PWA bottom menu.
	 * Called by the PWA module through the 'pwa_menu' hook context.
	 *
	 * URLs are built with dol_buildpath() so the pages work whether the module
	 * is installed in htdocs/listes or htdocs/custom/listes.
	 *
	 * @param\tarray\t\t$parameters\tHook parameters ('entries')
	 * @param\tCommonObject\t$object\t\tCurrent object (unused)
	 * @param\tstring\t\t$action\t\tCurrent action (unused)
	 * @param\tHookManager\t$hookmanager\tHook manager
	 * @return\tint\t\t\t\t\t0 (always, results pushed in resArray)
	 */
	public function pwaGetMenuEntries($parameters, &$object, &$action, $hookmanager)
	{
		global $user, $langs;

		if (empty($parameters['context']) || strpos($parameters['context'], 'pwa_menu') === false) {
			return 0;
		}

		$langs->load('listes@listes');

		$entries = array();

		$base_url = dol_buildpath('/listes/public/pwa/', 1);

		if (getDolGlobalInt('LISTS_IDENTIFIERS_ENABLE') && $user->hasRight('listes', 'identifiants', 'read')) {
			$entries[] = array(
				'section' => 'listes_identifiants',
				'url' => $base_url.'identifiants/index.php?pwa=1',
				'icon' => 'fa-key',
				'label_key' => 'PwaMenuListesIdentifiants',
			);
		}
		if (getDolGlobalInt('LISTS_DOMICILIATIONS_ENABLE') && $user->hasRight('listes', 'domiciliations', 'read')) {
			$entries[] = array(
				'section' => 'listes_domiciliations',
				'url' => $base_url.'domiciliations/index.php?pwa=1',
				'icon' => 'fa-university',
				'label_key' => 'PwaMenuListesDomiciliations',
			);
		}
		if (getDolGlobalInt('LISTS_SOFTWARES_ENABLE') && $user->hasRight('listes', 'softwares', 'read')) {
			$entries[] = array(
				'section' => 'listes_logiciels',
				'url' => $base_url.'logiciels/index.php?pwa=1',
				'icon' => 'fa-laptop-code',
				'label_key' => 'PwaMenuListesLogiciels',
			);
		}
		if (getDolGlobalInt('LISTS_SPAREPARTS_ENABLE') && $user->hasRight('listes', 'spareparts', 'read')) {
			$entries[] = array(
				'section' => 'listes_spareparts',
				'url' => $base_url.'spareparts/index.php?pwa=1',
				'icon' => 'fa-cogs',
				'label_key' => 'PwaMenuListesSpareparts',
			);
		}

		$this->results = $entries;
		return 0;
	}
}
