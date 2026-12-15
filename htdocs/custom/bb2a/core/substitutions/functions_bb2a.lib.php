<?php
/* Copyright (C) 2017  		Laurent Destailleur 	<eldy@users.sourceforge.net>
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
 * \file        core/substitutions/functions_bb2a.lib.php
 * \ingroup     BB2A
 * \brief       This file is a CRUD lib file for BB2A (substitutions)
 */
 dol_include_once('/bb2a/class/bb2a.class.php');
 require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';

 //$langs->loadLangs(array("bb2a@bb2a", "Propal", "Orders", "other"));




/** 		Function called to complete substitution array (before generating on ODT, or a personalized email)
 * 		functions xxx_completesubstitutionarray are called by make_substitutions() if file
 * 		is inside directory htdocs/core/substitutions
 *
 *		@param	array		$substitutionarray	Array with substitution key=>val
 *		@param	Translate	$langs			Output langs
 *		@param	Object		$object			Object to use to get values
 * 		@return	void					The entry parameter $substitutionarray is modified
 */
function bb2a_completesubstitutionarray(&$substitutionarray, $langs, $object)
{
	global $user, $langs, $conf, $db;
	if (is_object($object)) {
		if (isset($object->deposit_percent) && $object->deposit_percent > 0) {
			$substitutionarray['__DEPOSIT_PERCENT__'] = $object->deposit_percent;
			$substitutionarray['__DEPOSIT_AMOUNT__'] = price($object->total_ttc * $object->deposit_percent / 100);
		}
		if (!empty($object->date_livraison) && isset($object->date_livraison)) {
			$tmp = dol_getdate($object->date_livraison, true);
			$tmpnextday = dol_get_next_day($tmp['mday'], $tmp['mon'], $tmp['year']);
			$daynext = str_pad($tmpnextday['day'], 2, "0", STR_PAD_LEFT);
			$mondaynext = str_pad($tmpnextday['month'], 2, "0", STR_PAD_LEFT);
			$date = dol_print_date($object->date_livraison, "%Y%m%d");
			$heure = dol_print_date($object->date_livraison, "%H%M");
			$datenext = $tmp['year'].$mondaynext.$daynext;
			$substitutionarray['__DATE_DELIVERY_GOOGLE__'] = $date.'T'.$heure.'00z/'.$date.'T'.$heure.'00z&ctz=Europe/Paris';
			if ($heure == '0000') {
				$substitutionarray['__DATE_DELIVERY_GOOGLE__'] = $date.'T'.$heure.'00z/'.$datenext.'T'.$heure.'00z&ctz=Europe/Paris';
			}
		} else {
			$substitutionarray['__DATE_DELIVERY_GOOGLE__'] = '&ctz=Europe/Paris';
		}
	}
	if (isModEnabled('stock') && is_object($user) && !empty($user->fk_warehouse)) {
		
		$useridwarehouse = $user->fk_warehouse;
		require_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';
		$warehousestatic = new entrepot($db);
		$warehousestatic->fetch($useridwarehouse);
	

		$substitutionarray['__USER_WAREHOUSE_ID__'] = isset($warehousestatic->rowid) ? $warehousestatic->rowid : '';
		$substitutionarray['__USER_WAREHOUSE_REF__'] = isset($warehousestatic->ref) ? $warehousestatic->ref : '';
		$substitutionarray['__USER_WAREHOUSE_DESCRIPTION__'] = isset($warehousestatic->description) ? $warehousestatic->description : '';
		$substitutionarray['__USER_WAREHOUSE_ADDRESS__'] = isset($warehousestatic->address) ? $warehousestatic->address : '';
		$substitutionarray['__USER_WAREHOUSE_ZIP__'] = isset($warehousestatic->zip) ? $warehousestatic->zip : '';
		$substitutionarray['__USER_WAREHOUSE_TOWN__'] = isset($warehousestatic->town) ? $warehousestatic->town : '';
		$substitutionarray['__USER_WAREHOUSE_PHONE__'] = isset($warehousestatic->phone) ? (string) dol_print_phone($warehousestatic->phone, '', 0, 0, '', " ", '', '', -1) : '';
		$substitutionarray['__USER_WAREHOUSE_FAX__'] = isset($warehousestatic->fax) ? (string) dol_print_phone($warehousestatic->fax, '', 0, 0, '', " ", '', '', -1) : '';
	}
}
