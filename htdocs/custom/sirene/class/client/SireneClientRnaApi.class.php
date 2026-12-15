<?php
/* Copyright (C) 2025       Open-Dsi		<support@open-dsi.fr>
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
 *      \file       htdocs/sirene/class/client/SireneClientRnaApi.class.php
 *      \ingroup    sirene
 *      \brief      This file for managing Client RNA API
 */

dol_include_once('/sirene/class/client/SireneClientApi.class.php');
dol_include_once('/sirene/class/sirene.class.php');
dol_include_once('/sirene/lib/sirene.lib.php');

/**
 * 	Class to manage Client RNA API
 */
class SireneClientRnaApi extends SireneClientApi
{
	/**
	 * Constructor
	 *
	 * @param	DoliDB		$db		Database handler
	 */
	public function __construct($db)
	{
		global $conf;
		parent::__construct($db);

		$this->api_url = getSireneDolGlobalString('SIRENE_API_RNA_URI', 'https://siva-integ1.cegedim.cloud/apim/api-asso/api/structure/');
		$this->api_no_verify_ssl = empty(getSireneDolGlobalInt('SIRENE_API_RNA_VERIFY_SSL'));
	}

	/**
	 * Get a company info from the RNA API
	 *
	 * @param	string		$rna		Rna
	 * @return	array					Result null if KO otherwise the company infos converted (empty if not found)
	 */
	public function searchCompanyByRna($rna)
	{
		global $langs;
		$langs->load('sirene@sirene');
		$this->errors = [];

		$result = $this->sendToApi(self::METHOD_GET, $rna);
		if (!isset($result)) {
			$this->errors[] = $langs->trans('SireneErrorWhenGetCompanyByRna', $rna);
			dol_syslog(__METHOD__ . ': Error:' . $this->errorsToString(), LOG_ERR);
			return null;
		}

		if (!empty($result)) {
			return $this->convertRnaCompanyInfo($result);
		}

		return [];
	}

	/**
	 * Convert RNA info of the company to dolibarr company infos
	 *
	 * @param	array	$company_infos	From the RNA API
	 * @return	array					Company infos converted
	 */
	private function convertRnaCompanyInfo($company_infos)
	{
		global $langs;

		// Error 404
		if (isset($company_infos['erreur'])) {
			return [];
		}

		if (isset($company_infos['id_rna'])) {
			$rna = $company_infos['id_rna'];
		}

		if (isset($company_infos['id_siren'])) {
			$siren = $company_infos['id_siren'];
		}

		if (isset($company_infos['identite'])) {
			$company_identity = $company_infos['identite'];

			if (isset($company_identity['nom'])) {
				$company_name_all = $company_identity['nom'];
				$company_name = $company_identity['nom'];
			}

			if (isset($company_identity['id_siret_siege'])) {
				$siret = $company_identity['id_siret_siege'];
			}

			if (isset($company_identity['date_creation'])) {
				$date_creation = $company_identity['date_creation'];
			} elseif (isset($company_identity['date_creat'])) {
				$date_creation = $company_identity['date_creat'];
			}

			if (isset($company_identity['id_forme_juridique'])) {
				$legalcategory = $company_identity['legalcategory'];

				$legalcategory = strval($legalcategory);
				$legalcategory = substr($legalcategory, 0, 2);
				$legalcategory = intval($legalcategory);

				$legalcategory_id = dol_getIdFromCode($this->db, $legalcategory, 'c_forme_juridique', 'code', 'libelle', 0);
			}

			if ($company_identity["active"] == true) {
				$status = Sirene::COMPANY_ADMIN_STATUS_OPENED;
			} else {
				$status = Sirene::COMPANY_ADMIN_STATUS_CLOSED;
			}
		}

		if (isset($company_infos['coordonnees'])) {
			if (isset($company_infos['coordonnees']['adresse_siege_sirene'])) {
				$company_address = $company_infos["coordonnees"]["adresse_siege_sirene"];
			} else {
				$company_address = $company_infos["coordonnees"]["adresse_siege"];
			}
		}

		if (isset($company_address)) {
			$address_all = ' ' . $company_address['num_voie'];
			$address_all .= ' ' . $company_address['type_voie'];
			$address_all .= ' ' . $company_address['voie'];

			$address = $address_all;

			$town = $company_address['commune'];

			$address_all .= ' ' . $company_address['commune'];
			$address_all .= ' ' . $company_address['cp'] . ' ';

			$zip_code = $company_address['cp'];

			$state_all = $company_address['cp'];

			$state_san = preg_replace('[\W]', '', $state_all);
			$state_san = substr(str_pad($state_san, 5, "0", STR_PAD_LEFT), 0, 3);

			if ($state_san < 970) $state_san = substr($state_san, 0, 2); // Compatibilité DOM-TOM

			$state_id = dol_getIdFromCode($this->db, $state_san, 'c_departements', 'code_departement', 'rowid', 0);
		}

		$status_all = $status == Sirene::COMPANY_ADMIN_STATUS_OPENED ? '<span style="color:green;">' . $langs->trans('SireneEstablishmentOpened') . '</span>' : '<span style="color:red;">' . $langs->trans('SireneEstablishmentClosed') . '</span>';

		return array(
			'company_name' => $this->isValueDefined($company_name ?? ''),
			'firstname' => $this->isValueDefined($firstname ?? ''),
			'civility' => $this->isValueDefined($civility ?? ''),
			'company_name_alias' => $this->isValueDefined($company_name_alias ?? ''),
			'private' => $this->isValueDefined($private ?? ''),
			'company_name_all' => $this->isValueDefined($company_name_all ?? ''),
			'date_creation' => $this->isValueDefined($date_creation ?? ''),
			'status' => $this->isValueDefined($status ?? ''),
			'status_all' => $status_all,
			'address' => $this->isValueDefined($address ?? ''),
			'zipcode' => $this->isValueDefined($zip_code ?? ''),
			'town' => $this->isValueDefined($town ?? ''),
			'state' => $this->isValueDefined($state ?? ''),
			'state_id' => $this->isValueDefined($state_id ?? ''),
			'state_san' => $this->isValueDefined($state_san ?? ''),
			'state_all' => $this->isValueDefined($state_all ?? ''),
			'address_all' => $this->isValueDefined($address_all ?? ''),
			'siren' => $this->isValueDefined($siren ?? ''),
			'siret' => $this->isValueDefined($siret ?? ''),
			'rna' => $this->isValueDefined($rna ?? ''),
			'nic' => $this->isValueDefined(substr($siret ?? '', -5)),
			'codenaf' => $this->isValueDefined($codenaf ?? ''),
			'codenaf_san' => $this->isValueDefined($codenaf_san ?? ''),
			'codenaf_all' => $this->isValueDefined($codenaf_all ?? ''),
			'country' => $this->isValueDefined($country ?? ''),
			'country_san' => $this->isValueDefined($country_san ?? ''),
			'country_id' => $this->isValueDefined($country_id ?? ''),
			'country_code' => $this->isValueDefined($country_code ?? ''),
			'sirene_tva_intra' => $this->isValueDefined($tva_intra ?? ''),
			'staff_code' => $this->isValueDefined($staff_code ?? ''),
			'staff' => $this->isValueDefined($staff ?? ''),
			'staff_label' => $this->isValueDefined($staff_label ?? ''),
			'legalcategory' => $this->isValueDefined($legalcategory ?? ''),
			'legalcategory_id' => $this->isValueDefined($legalcategory_id ?? ''),
			'latitude' => '',
			'longitude' => '',
			'siege' => $this->isValueDefined($siege ?? ''),
		);
	}

	/**
	 * Return value if defined otherwise empty
	 *
	 * @param	mixed	$value	Value returned by sirene
	 * @return	mixed			Value if defined otherwise empty
	 */
	protected function isValueDefined($value)
	{
		if (is_string($value)) $value = trim($value);
		return ((isset($value) && $value != '[ND]') ? $value : '');
	}
}
