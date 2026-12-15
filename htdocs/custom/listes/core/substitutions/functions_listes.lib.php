<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
 * Copyright (C) 2020 		BERTON Anthony 			<bertonanthony@gmail.com>
 * Copyright (C) ---Put here your own copyright and developer email---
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
 * \file        core/substitutions/functions_listes.lib.php
 * \ingroup     listes
 * \brief       This file is a CRUD lib file for listes (substitutions)
 */
 dol_include_once('/listes/class/identifiants.class.php');
 //$langs->loadLangs(array("listes@listes", "Propal", "Orders", "other"));
 dol_include_once('/listes/class/domiciliations.class.php');




/** 		Function called to complete substitution array (before generating on ODT, or a personalized email)
 * 		functions xxx_completesubstitutionarray are called by make_substitutions() if file
 * 		is inside directory htdocs/core/substitutions
 *
 *		@param	array		$substitutionarray	Array with substitution key=>val
 *		@param	Translate	$langs			Output langs
 *		@param	Object		$object			Object to use to get values
 * 		@return	void					The entry parameter $substitutionarray is modified
 */
function listes_completesubstitutionarray(&$substitutionarray, $langs, $object)
{
	global $langs, $conf,$db, $user;

	if ($user->hasRight('listes', 'read')) {
		//Identifiants
		if (!empty($object->fk_soc) || isset($object->element) ? $object->element == 'societe' : '') {
			$sql = "SELECT i.rowid, i.ref, i.identifiant, i.fk_soc";
			$sql.= " FROM ".MAIN_DB_PREFIX."listes_identifiants as i" ;
			if ($object->element == 'societe') $sql.= " WHERE i.fk_soc = ".$object->id;
			if (!empty($object->fk_soc)) $sql.= " WHERE i.fk_soc = ".$object->fk_soc;
			$resql = $db->query($sql);
			if ($resql) {
				foreach ($resql as $ident => $val) {
					$substitutionarray['__LISTS_IDENT_'.$val['ref'].'__'] = isset($val['identifiant']) ? $val['identifiant'] : '';
				}
				//Domiciliations
			}
			$sql = "SELECT *";
			$sql.= " FROM ".MAIN_DB_PREFIX."listes_domiciliations as d" ;
			if ($object->element == 'societe') $sql.= " WHERE d.fk_soc = ".$object->id;
			if (!empty($object->fk_soc)) $sql.= " WHERE d.fk_soc = ".$object->fk_soc;
			$resql = $db->query($sql);
			if ($resql) {
				foreach ($resql as $ident => $val) {
					$substitutionarray['__LISTS_DOM_DOM_'.$val['ref'].'__'] = isset($val['domiciliation']) ? $val['domiciliation'] : '';
					$substitutionarray['__LISTS_DOM_BNQ_CODE'.$val['ref'].'__'] = isset($val['code_banque']) ? $val['code_banque'] : '';
					$substitutionarray['__LISTS_DOM_PAD_'.$val['ref'].'__'] = isset($val['pad']) ? $val['pad'] : '';
					$substitutionarray['__LISTS_DOM_RAC_'.$val['ref'].'__'] = isset($val['rac']) ? $val['rac'] : '';
					$substitutionarray['__LISTS_DOM_BIN_'.$val['ref'].'__'] = isset($val['bin']) ? $val['bin'] : '';
					$substitutionarray['__LISTS_DOM_LOGIC_'.$val['ref'].'__'] = isset($val['logic']) ? $val['logic'] : '';
				}
			}
		}
		//Contact
	}
	//__CONTACT_NAME_CUSTOMER__
}
