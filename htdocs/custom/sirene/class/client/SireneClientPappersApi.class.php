<?php
/* Copyright (C) 2026       Open-Dsi		<support@open-dsi.fr>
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
 *      \file       htdocs/sirene/class/client/SireneClientPappersApi.class.php
 *      \ingroup    sirene
 *      \brief      This file for managing Client Pappers API
 */

dol_include_once('/sirene/class/client/SireneClientApi.class.php');
dol_include_once('/sirene/class/sirene.class.php');
dol_include_once('/sirene/lib/sirene.lib.php');

/**
 *  Class to manage Client Pappers API
 *
 *  API documentation: https://www.pappers.fr/api/documentation
 *  The API key must be set in the module configuration (SIRENE_API_PAPPERS_KEY),
 *  it is sent in the "api-key" header of each request.
 */
class SireneClientPappersApi extends SireneClientApi
{
	/**
	 * @var string  Pappers API key
	 */
	public $api_key;

	const PAPPERS_API_DEFAULT_URL = 'https://api.pappers.fr/v2/';


	/**
	 * Constructor
	 *
	 * @param	DoliDB		$db		Database handler
	 */
	public function __construct($db)
	{
		global $conf;
		parent::__construct($db);

		$this->api_key = getSireneDolGlobalString('SIRENE_API_PAPPERS_KEY');
		$this->api_url = getSireneDolGlobalString('SIRENE_API_PAPPERS_URI', self::PAPPERS_API_DEFAULT_URL);
		$this->api_no_verify_ssl = empty(getSireneDolGlobalInt('SIRENE_API_PAPPERS_VERIFY_SSL'));
	}

	/**
	 *  Connect to the API
	 *
	 * @return	int		                <0 if KO, >0 if OK
	 */
	public function connection()
	{
		global $langs;
		$langs->load('sirene@sirene');

		if (empty($this->api_key)) {
			$this->error = $langs->trans('SireneErrorWhenConnectToPappers');
			$this->errors = array($this->error);
			dol_syslog(__METHOD__ . " Error: " . $this->error, LOG_ERR);
			return -1;
		}

		return parent::connection();
	}

	/**
	 *  Send to the Api
	 *
	 * @param   string  $method              Method request
	 * @param   string  $url                 Url request
	 * @param   array   $options             Options request
	 * @param   bool 	$without_prefix       Without api url prefix
	 * @param   int 	$status_code          Status code returned
	 * @param   int 	$error_info           Error info returned
	 * @return	array                                        null if KO otherwise result data
	 */
	public function sendToApi($method, $url, $options = [], $without_prefix = false, &$status_code = null, &$error_info = null)
	{
		if (!empty($this->api_key)) {
			// Pappers API authentication, the api-key header is the recommended method
			$options['headers']['api-key'] = $this->api_key;
		}

		return parent::sendToApi($method, $url, $options, $without_prefix, $status_code, $error_info);
	}

	/**
	 * Suggest a solution for the error.
	 * Mainly for codes 401, 402 and 429.
	 *
	 * @param	int		$err_code	Error code
	 * @return	string				Translated string for a solution
	 */
	protected function suggestSolutionToHTTPError(int $err_code)
	{
		global $langs;
		$langs->load('sirene@sirene');

		switch ($err_code) {
			case 401:
				$message = 'SirenePappersSolutionForError401';
				break;
			case 402:
				$message = 'SirenePappersSolutionForError402';
				break;
			case 403:
				$message = 'SirenePappersSolutionForError403';
				break;
			case 429:
				$message = 'SirenePappersSolutionForError429';
				break;
			default:
				$message = '';
		}

		return $langs->transnoentities($message);
	}

	/**
	 * Get a single company by its siren with the pappers API
	 *
	 * @param	string		$siren	    Siren
	 * @return	array				    Result null if KO otherwise the company infos converted (empty if not found)
	 */
	public function getOneCompanyBySiren($siren)
	{
		return $this->getCompany($siren, '');
	}

	/**
	 * Get a single company by its siret with the pappers API
	 *
	 * @param	string		$siret		Siret
	 * @return	array				    Result null if KO otherwise the company infos converted (empty if not found)
	 */
	public function getOneCompanyBySiret($siret)
	{
		return $this->getCompany('', $siret);
	}

	/**
	 * Get a single company by its siren or siret with the pappers API
	 *
	 * @param	string		$siren		Siren
	 * @param	string		$siret		Siret
	 * @return	array				    Result null if KO otherwise the company infos converted (empty if not found)
	 */
	private function getCompany($siren, $siret)
	{
		global $langs;
		$langs->load('sirene@sirene');
		$this->errors = [];

		if (empty($siren) && empty($siret)) {
			$this->errors[] = $langs->trans('SireneWarningProvideAtLeastOneCriteria');
			return null;
		}

		$query = ['autoriser_absence_insee' => 'true'];
		if (!empty($siren)) $query['siren'] = $siren;
		if (!empty($siret)) $query['siret'] = $siret;

		$status_code = '';
		$result = $this->sendToApi(self::METHOD_GET, 'entreprise', [
			GuzzleHttp\RequestOptions::QUERY => $query,
		], false, $status_code);
		if (!isset($result) ) {
			if ($status_code == 404) return []; // Company not found
			$this->errors[] = $langs->trans(!empty($siret) ? 'SireneErrorWhenGetOneCompanyBySiret' : 'SireneErrorWhenGetOneCompanyBySiren', !empty($siren) ? $siren : $siret);
			dol_syslog(__METHOD__ . ': Error:' . $this->errorsToString(), LOG_ERR);
			return null;
		}

		if (empty($result['siren'])) {
			$this->errors[] = $langs->trans('SireneErrorBadConvertResult');
			dol_syslog(__METHOD__ . ': Error:' . $this->errorsToString(), LOG_ERR);
			return null;
		}

		// With a siren the API returns all establishments in 'etablissements', with a siret only the requested one in 'etablissement'
		if (!empty($siret) && !empty($result['etablissement'])) {
			return $this->convertPappersCompanyInfo($result, $result['etablissement']);
		}
		if (!empty($result['siege'])) {
			return $this->convertPappersCompanyInfo($result, $result['siege']);
		}

		return [];
	}

	/**
	 *  Get all companies found when search with the pappers API
	 *
	 * @param	string			$company_name			Search by company name
	 * @param	string			$siren					Search by siren
	 * @param	string|array	$siret					Search by siret or a list of siret
	 * @param	string			$rna					Search by rna
	 * @param	string			$naf					Search by naf
	 * @param	string			$zipcode				Search by zip code
	 * @param	string			$nombre					Maximum number of results
	 * @param	string			$town					Search by town
	 * @param	int				$only_open				Search only open
	 * @param	int				$only_company_siege		Search by company siege only (always the case with pappers)
	 * @return	array									Result null if KO otherwise the list of company infos converted (empty if not found)
	 */
	public function searchCompanies($company_name, $siren, $siret, $rna, $naf, $zipcode, $nombre, $town = '', $only_open = 0, $only_company_siege = 0)
	{
		global $langs;
		$langs->load('sirene@sirene');
		$this->errors = [];

		// An exact identifier (SIREN/SIRET/RNA) takes precedence over unreliable identification criteria (name, naf, zipcode, town)
		if (!empty($rna)) {
			// The pappers API does not support rna in the search so we get the association by its RNA
			$companies_infos = $this->getAssociationByRna($rna);
			if (!isset($companies_infos)) return null;
			if (!empty($companies_infos)) return array($companies_infos);
			return [];
		}

		if (!empty($siret)) {
			$companies_infos = [];
			foreach ((is_array($siret) ? $siret : array($siret)) as $siret_item) {
				$company_infos = $this->getCompany('', $siret_item);
				if (!isset($company_infos)) return null;
				if (!empty($company_infos)) $companies_infos[] = $company_infos;
			}
			return $companies_infos;
		}

		if (!empty($siren)) {
			$company_infos = $this->getCompany($siren, '');
			if (!isset($company_infos)) return null;
			if (!empty($company_infos)) return array($company_infos);
			return [];
		}

		// Set filters
		$query = array();
		if (!empty($company_name)) $query['q'] = $company_name;
		if (!empty($town)) $query['q'] = trim(($query['q'] ?? '') . ' ' . $town);
		if (!empty($naf)) $query['code_naf'] = $naf;
		if (!empty($zipcode)) $query['code_postal'] = $zipcode;
		if (!empty($only_open)) $query['entreprise_cessee'] = 'false';
		$query['par_page'] = max(1, min(100, (int) $nombre));

		$status_code = '';
		$result = $this->sendToApi(self::METHOD_GET, 'recherche', [
			GuzzleHttp\RequestOptions::QUERY => $query,
		], false, $status_code);
		if (!isset($result['resultats']) && $status_code != 404) {
			$this->errors = array_merge([$langs->trans('SireneErrorWhenSearchCompanies')], $this->errors);
			dol_syslog(__METHOD__ . ': Error:' . $this->errorsToString(), LOG_ERR);
			return null;
		}

		$companies_infos = [];
		if (isset($result['resultats'])) {
			foreach ($result['resultats'] as $info) {
				// The pappers API search always returns the siege of the company
				$companies_infos[] = $this->convertPappersCompanyInfo($info, !empty($info['siege']) ? $info['siege'] : array());
			}
		}

		return $companies_infos;
	}

	/**
	 * Get an association info by its RNA with the pappers API
	 *
	 * @param	string		$rna		Rna
	 * @return	array					Result null if KO otherwise the association infos converted (empty if not found)
	 */
	public function getAssociationByRna($rna)
	{
		global $langs;
		$langs->load('sirene@sirene');
		$this->errors = [];

		$status_code = '';
		$result = $this->sendToApi(self::METHOD_GET, 'association', [
			GuzzleHttp\RequestOptions::QUERY => ['id_association' => $rna],
		], false, $status_code);
		if (!isset($result)) {
			if ($status_code == 404) return []; // Association not found
			$this->errors[] = $langs->trans('SireneErrorWhenGetAssociationByRna', $rna);
			dol_syslog(__METHOD__ . ': Error:' . $this->errorsToString(), LOG_ERR);
			return null;
		}

		if (!empty($result)) {
			return $this->convertPappersAssociationInfo($result);
		}

		return [];
	}

	/**
	 * Convert pappers info of the company to dolibarr company infos
	 *
	 * @param	array	$entreprise		From the Pappers API, enterprise infos
	 * @param	array	$etablissement	From the Pappers API, establishment (siege) infos
	 * @return	array					Company infos converted
	 */
	private function convertPappersCompanyInfo(array $entreprise, $etablissement = array())
	{
		global $langs;
		$langs->load('sirene@sirene');

		$etablissement = is_array($etablissement) ? $etablissement : array();

		$siren = $entreprise['siren'] ?? '';
		$siret = $etablissement['siret'] ?? ($entreprise['siege']['siret'] ?? $siren . ($entreprise['nic_siege'] ?? ''));
		$nic = $etablissement['nic'] ?? (!empty($siret) ? substr($siret, -5) : '');

		$private = empty($entreprise['personne_morale']) ? 1 : 0;

		if (!$private) {
			// Morale
			$company_name = $entreprise['denomination'] ?? '';
			if (empty($company_name)) $company_name = $entreprise['nom_entreprise'] ?? '';

			$company_name_alias = $entreprise['sigle'] ?? '';
			if (empty($company_name_alias)) $company_name_alias = $etablissement['enseigne'] ?? '';
			if (empty($company_name_alias)) $company_name_alias = $etablissement['nom_commercial'] ?? '';
			if (!empty($company_name_alias)) $company_name_alias = trim($company_name_alias);
			if ($company_name == $company_name_alias) $company_name_alias = '';

			$firstname = '';
			$civility = '';

			$company_name_all = $company_name;
		} else {
			// Physique
			$company_name = $entreprise['nom'] ?? '';
			if (empty($company_name)) $company_name = $entreprise['nom_entreprise'] ?? '';

			$firstname = $entreprise['prenom'] ?? '';
			$company_name_alias = '';

			$civility = ($entreprise['sexe'] ?? '') == 'M' ? 'MR' : 'MME';
			$civility_all = ($entreprise['sexe'] ?? '') == 'M' ? 'M.' : 'Mme';

			$company_name_all = $civility_all . ' ' . dolGetFirstLastname($firstname, $company_name);
		}
		if (!empty($company_name_alias)) $company_name_all .= ' (' . $company_name_alias . ')';

		$date_creation = $etablissement['date_creation'] ?? ($entreprise['date_creation'] ?? '');
		$date_creation = !empty($etablissement['date_creation_formate']) ? $etablissement['date_creation_formate'] : (!empty($entreprise['date_creation_formate']) ? $entreprise['date_creation_formate'] : $date_creation);
		if (!empty($date_creation) && strlen($date_creation) == 10 && $date_creation[4] == '-') {
			$date_creation = dol_print_date(strtotime($date_creation), 'day');
		}
		if (empty($date_creation)) $date_creation = 'N/A';

		$status = Sirene::COMPANY_ADMIN_STATUS_OPENED;
		if (!empty($etablissement['etablissement_cesse']) || !empty($entreprise['entreprise_cessee'])) {
			$status = Sirene::COMPANY_ADMIN_STATUS_CLOSED;
		}
		$status_all = '<span style="color:' . ($status != Sirene::COMPANY_ADMIN_STATUS_OPENED ? 'red' : 'green') . ';">' . $langs->trans($status != Sirene::COMPANY_ADMIN_STATUS_OPENED ? 'SireneEstablishmentClosed' : 'SireneEstablishmentOpened') . '</span>';

		$address = $etablissement['adresse_ligne_1'] ?? '';
		if (empty($address)) {
			$address = $this->isValueDefined($etablissement['numero_voie'] ?? '');
			$address .= $this->isValueDefined($etablissement['indice_repetition'] ?? '');
			$address .= ' ' . $this->isValueDefined($etablissement['type_voie'] ?? '');
			$address .= ' ' . $this->isValueDefined($etablissement['libelle_voie'] ?? '');
		}
		$zip_code = $this->isValueDefined($etablissement['code_postal'] ?? '');
		$town = $this->isValueDefined($etablissement['ville'] ?? '');
		$address_all = trim($address . ' ' . $this->isValueDefined($etablissement['complement_adresse'] ?? '') . ' ' . $zip_code . ' ' . $town);

		// State from zip code
		$state_all = $zip_code;
		$state_san = preg_replace('[\W]', '', $zip_code);
		$state_san = substr(str_pad($state_san, 5, "0", STR_PAD_LEFT), 0, 3);
		if ($state_san < 970) $state_san = substr($state_san, 0, 2); // Compatibilite DOM-TOM
		$state_id = dol_getIdFromCode($this->db, $state_san, 'c_departements', 'code_departement', 'rowid', 0);

		// Country: the pappers API concern only french establishments so France by default
		$country_code = '';
		$country_san = $this->isValueDefined($etablissement['code_pays'] ?? '');
		if (!empty($country_san)) {
			$country_code_result = dol_getIdFromCode($this->db, $country_san, 'c_sirene_country', 'code_sirene', 'country_code', 0);
			if (!empty($country_code_result) && $country_code_result != -1) $country_code = $country_code_result;
		}
		if (empty($country_code)) $country_code = 'FR';
		require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php';
		$country = getCountry($country_code);
		$country_id = dol_getIdFromCode($this->db, $country_code, 'c_country', 'code', 'rowid', 0);

		// Code NAF
		$codenaf = !empty($etablissement['code_naf']) ? $etablissement['code_naf'] : ($entreprise['code_naf'] ?? '');
		$codenaf_san = preg_replace('[\W]', '', $codenaf);
		$codenaf_san = str_pad($codenaf_san, 5, "0", STR_PAD_LEFT);
		$codenaf_libelle = !empty($etablissement['libelle_code_naf']) ? $etablissement['libelle_code_naf'] : ($entreprise['libelle_code_naf'] ?? '');

		$codenaf_all = $codenaf;
		$sql = "SELECT label FROM " . MAIN_DB_PREFIX . "c_codenaf WHERE code = '" . $this->db->escape($codenaf_san) . "'";
		$resql = $this->db->query($sql);
		if ($resql && ($obj = $this->db->fetch_object($resql))) {
			$codenaf_all .= ' - ' . $obj->label;
		} elseif (!empty($codenaf_libelle)) {
			$codenaf_all .= ' - ' . $codenaf_libelle;
		}

		// RNA
		$rna = $entreprise['association']['id_association'] ?? '';

		// Intra-community vat number
		$tva_intra = $entreprise['numero_tva_intracommunautaire'] ?? '';
		if (empty($tva_intra) && !empty($siren)) {
			$coef = 97;
			$vatintracalc = fmod($siren, $coef);
			$vatintracalc2 = fmod((12 + 3 * $vatintracalc), $coef);
			$tva_intra = 'FR' . str_pad($vatintracalc2, 2, 0, STR_PAD_LEFT) . $siren;
		}

		// Staff from the sirene nomenclature
		$staff_code = $entreprise['tranche_effectif'] ?? '';
		$staff_code = intval($staff_code);
		$staff_code = dol_getIdFromCode($this->db, $staff_code, 'c_sirene_staff', 'code_sirene_staff', 'code_dolibarr_staff', 0);
		$staff_label = dol_getIdFromCode($this->db, $staff_code, 'c_effectif', 'code', 'libelle', 0);
		$staff = dol_getIdFromCode($this->db, $staff_code, 'c_effectif', 'code', 'id', 0);

		// Legal category: take only the first 2 digits to align with the level 2 used by Dolibarr in the table llx_c_forme_juridique
		$legalcategory = $entreprise['categorie_juridique'] ?? '';
		$legalcategory = strval($legalcategory);
		$legalcategory = substr($legalcategory, 0, 2);
		$legalcategory = intval($legalcategory);
		$legalcategory_id = dol_getIdFromCode($this->db, $legalcategory, 'c_forme_juridique', 'code', 'libelle', 0);

		// Siege
		$siege = 0;
		if (!empty($etablissement['siege'])) {
			$siege = 1;
		}

		return array(
			'company_name' => $this->isValueDefined($company_name ?? ''),
			'firstname' => $this->isValueDefined($firstname ?? ''),
			'civility' => $this->isValueDefined($civility ?? ''),
			'company_name_alias' => $this->isValueDefined($company_name_alias ?? ''),
			'private' => $this->isValueDefined($private ?? ''),
			'company_name_all' => $this->isValueDefined($company_name_all ?? ''),
			'date_creation' => $this->isValueDefined($date_creation ?? ''),
			'status' => $this->isValueDefined($status ?? ''),
			'status_all' => $this->isValueDefined($status_all ?? ''),
			'address' => $this->isValueDefined($address ?? ''),
			'zipcode' => $this->isValueDefined($zip_code ?? ''),
			'town' => $this->isValueDefined($town ?? ''),
			'state' => $this->isValueDefined($state_all ?? ''),
			'state_id' => $this->isValueDefined($state_id ?? ''),
			'state_san' => $this->isValueDefined($state_san ?? ''),
			'state_all' => $this->isValueDefined($state_all ?? ''),
			'address_all' => $this->isValueDefined($address_all ?? ''),
			'siren' => $this->isValueDefined($siren ?? ''),
			'siret' => $this->isValueDefined($siret ?? ''),
			'nic' => $this->isValueDefined($nic ?? ''),
			'rna' => $this->isValueDefined($rna ?? ''),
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
			'latitude' => $this->isValueDefined($etablissement['latitude'] ?? ''),
			'longitude' => $this->isValueDefined($etablissement['longitude'] ?? ''),
			'siege' => $siege,
		);
	}

	/**
	 * Convert pappers info of the association to dolibarr company infos
	 *
	 * @param	array	$association	From the Pappers API
	 * @return	array					Association infos converted
	 */
	private function convertPappersAssociationInfo(array $association)
	{
		global $langs;
		$langs->load('sirene@sirene');

		$rna = $association['id_association'] ?? '';
		$siret = $association['siret'] ?? '';
		$siren = !empty($siret) ? substr($siret, 0, 9) : '';
		$nic = !empty($siret) ? substr($siret, -5) : '';

		$company_name = $association['denomination'] ?? '';
		$company_name_all = $company_name;

		$date_creation = $association['date_creation'] ?? '';
		if (!empty($date_creation)) {
			$date_creation = dol_print_date(strtotime($date_creation), 'day');
		} else {
			$date_creation = 'N/A';
		}

		$status = !empty($association['date_declaration_dissolution']) ? Sirene::COMPANY_ADMIN_STATUS_CLOSED : Sirene::COMPANY_ADMIN_STATUS_OPENED;
		$status_all = '<span style="color:' . ($status != Sirene::COMPANY_ADMIN_STATUS_OPENED ? 'red' : 'green') . ';">' . $langs->trans($status != Sirene::COMPANY_ADMIN_STATUS_OPENED ? 'SireneEstablishmentClosed' : 'SireneEstablishmentOpened') . '</span>';

		$association_address = !empty($association['adresse_siege']) && is_array($association['adresse_siege']) ? $association['adresse_siege'] : array();

		$address = $association_address['adresse_ligne_1'] ?? '';
		if (empty($address)) {
			$address = $this->isValueDefined($association_address['numero_voie'] ?? '');
			$address .= $this->isValueDefined($association_address['indice_repetition'] ?? '');
			$address .= ' ' . $this->isValueDefined($association_address['type_voie'] ?? '');
			$address .= ' ' . $this->isValueDefined($association_address['libelle_voie'] ?? '');
		}
		$zip_code = $this->isValueDefined($association_address['code_postal'] ?? '');
		$town = $this->isValueDefined($association_address['ville'] ?? '');
		$address_all = trim($address . ' ' . $this->isValueDefined($association_address['complement_adresse'] ?? '') . ' ' . $zip_code . ' ' . $town);

		// State from zip code
		$state_all = $zip_code;
		$state_san = preg_replace('[\W]', '', $zip_code);
		$state_san = substr(str_pad($state_san, 5, "0", STR_PAD_LEFT), 0, 3);
		if ($state_san < 970) $state_san = substr($state_san, 0, 2); // Compatibilite DOM-TOM
		$state_id = dol_getIdFromCode($this->db, $state_san, 'c_departements', 'code_departement', 'rowid', 0);

		// The pappers API is about french data so France by default
		require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php';
		$country_code = 'FR';
		$country = getCountry($country_code);
		$country_id = dol_getIdFromCode($this->db, $country_code, 'c_country', 'code', 'rowid', 0);

		return array(
			'company_name' => $this->isValueDefined($company_name ?? ''),
			'firstname' => '',
			'civility' => '',
			'company_name_alias' => '',
			'private' => '',
			'company_name_all' => $this->isValueDefined($company_name_all ?? ''),
			'date_creation' => $this->isValueDefined($date_creation ?? ''),
			'status' => $this->isValueDefined($status ?? ''),
			'status_all' => $this->isValueDefined($status_all ?? ''),
			'address' => $this->isValueDefined($address ?? ''),
			'zipcode' => $this->isValueDefined($zip_code ?? ''),
			'town' => $this->isValueDefined($town ?? ''),
			'state' => $this->isValueDefined($state_all ?? ''),
			'state_id' => $this->isValueDefined($state_id ?? ''),
			'state_san' => $this->isValueDefined($state_san ?? ''),
			'state_all' => $this->isValueDefined($state_all ?? ''),
			'address_all' => $this->isValueDefined($address_all ?? ''),
			'siren' => $this->isValueDefined($siren ?? ''),
			'siret' => $this->isValueDefined($siret ?? ''),
			'nic' => $this->isValueDefined($nic ?? ''),
			'rna' => $this->isValueDefined($rna ?? ''),
			'codenaf' => '',
			'codenaf_san' => '',
			'codenaf_all' => '',
			'country' => $this->isValueDefined($country ?? ''),
			'country_san' => '',
			'country_id' => $this->isValueDefined($country_id ?? ''),
			'country_code' => $this->isValueDefined($country_code ?? ''),
			'sirene_tva_intra' => '',
			'staff_code' => '',
			'staff' => '',
			'staff_label' => '',
			'legalcategory' => '',
			'legalcategory_id' => '',
			'latitude' => '',
			'longitude' => '',
			'siege' => 1,
		);
	}

	/**
	 * Return value if defined otherwise empty
	 *
	 * @param	mixed	$value	Value returned by pappers
	 * @return	mixed			Value if defined otherwise empty
	 */
	protected function isValueDefined($value)
	{
		if (is_string($value)) $value = trim($value);
		return ((isset($value) && $value != '[ND]') ? $value : '');
	}
}
