<?php
/* Copyright (C) 2025      Open-DSI             <support@open-dsi.fr>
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
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file    htdocs/sirene/class/codenaf.class.php
 * \ingroup sirene
 * \brief
 */
dol_include_once('/sirene/lib/sirene.lib.php');


/**
 * Class CodeNaf
 *
 * Put here description of your class
 */
class CodeNaf
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;
	/**
	 * @var string Error
	 */
	public $error = '';
	/**
	 * @var array Errors
	 */
	public $errors = array();


	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Get default code naf version depending on date
	 *
	 * @return int		Code Naf version
	 */
	public function getDefaultVersion()
	{
		$now = dol_now();

		if ($now >= dol_mktime(0, 0, 0, 1, 1, 2027)) {
			return 2025;
		}

		return 2008;
	}

	/**
	 * Get current code naf version
	 *
	 * @param	int		$default	Default version if not found
	 * @return	int					Result <0 if KO otherwise the current code naf version
	 */
	public function getCurrentVersion($default = 0)
	{
		global $langs;

		// Get saved version
		$currentVersion = getSireneDolGlobalInt('SIRENE_CODENAF_VERSION');

		// Search version from table if exist
		if ($currentVersion == 0) {
			$dir = dol_buildpath("/sirene/install/data/", 0);
			if (is_dir($dir)) {
				$dirHandle = opendir($dir);
				if (is_resource($dirHandle)) {
					$separator = getSireneDolGlobalString('CODENAF_CSV_SEPARATOR_TO_USE', ';');
					$enclosure = getSireneDolGlobalString('CODENAF_CSV_ENCLOSURE_TO_USE', '"');
					$escape = getSireneDolGlobalString('CODENAF_CSV_ESCAPE_TO_USE', '\\');

					while (($file = readdir($dirHandle)) !== false) {
						if (preg_match('/codenaf\.(\d+)\.csv$/i', $file, $matches)) {
							$error = 0;
							$found = false;
							$fileVersion = (int) $matches[1];
							$filepath = rtrim($dir, '/') . '/' . $file;

							$fileHandle = fopen($filepath, "r");
							if ($fileHandle === false) {
								$langs->load('errors');
								$this->errors[] = $langs->trans('ErrorFileNotFound', $filepath);
								$error++;
							} else {
								if (($data = fgetcsv($fileHandle, 4096, $separator, $enclosure, $escape)) !== false) {
									if (isset($data[0]) && !empty($data[0]) && isset($data[1]) && !empty($data[1])) {
										$sql = "SELECT COUNT(*) as nb FROM " . MAIN_DB_PREFIX . "c_codenaf WHERE code = '" . $this->db->escape(strtoupper($data[0])) . "'";
										$resql = $this->db->query($sql);
										if (!$resql) {
											if ($this->db->lasterrno() == 'DB_ERROR_NOSUCHTABLE') {
												// Table not exist
												$found = true;
											} else {
												$this->errors[] = $this->db->lasterror();
												$error++;
											}
										} elseif ($obj = $this->db->fetch_object($resql)) {
											if ($obj->nb > 0) {
												$currentVersion = $fileVersion;
												$found = true;
											}
										}
									} else {
										$this->errors[] = $langs->trans('SireneErrorCodeNafFetchLine', 1, $filepath);
										$error++;
									}
								}

								fclose($fileHandle);
							}

							if ($error) {
								return -1;
							} elseif ($found) {
								break;
							}
						}
					}
				}
			}
		}

		// Set default version if not found
		if ($currentVersion == 0) {
			$currentVersion = $default;
		}

		return $currentVersion;
	}

	/**
	 * Set current code naf version
	 *
	 * @param	int		$version	Current version
	 * @return	int					Result <0 if KO, >0 if OK
	 */
	public function setCurrentVersion($version)
	{
		global $conf, $langs;

		$result = dolibarr_set_const($this->db, 'SIRENE_CODENAF_VERSION', $version, 'chaine', 0, '', $conf->entity);
		if ($result < 0) {
			$langs->load('sirene@sirene');
			$this->errors[] = $langs->trans('SireneErrorCodeNafSetVersion', $version) . ' : ' . $this->db->lasterror();
			return -1;
		}

		return 1;
	}

	/**
	 * Load Code Naf CSV into table
	 *
	 * @param	int		$forceVersion		Force reimport of all values into database for this version
	 * @param	bool	$donotsetversion	Don't set version with the current version when all values have been inserted without errors
	 * @return  int							Result <0 if KO, =0 do nothing otherwise the number of code NAF added
	 */
	public function importCsv($forceVersion = 0, $donotsetversion = false)
	{
		global $langs;

		$this->error = '';
		$this->errors = array();
		$langs->load('sirene@sirene');

		// Get code naf version to load
		$codeNafVersion = $this->getCurrentVersion();
		if ($codeNafVersion < 0) {
			return -1;
		} elseif ($forceVersion || $codeNafVersion == 0) {
			$codeNafVersion = $forceVersion > 0 ? $forceVersion : ($codeNafVersion == 0 ? $this->getDefaultVersion() : $codeNafVersion);
		} else {
			return 0;
		}

		$filepath = dol_buildpath('/sirene/install/data/codenaf.' . $codeNafVersion . '.csv', 0);
		if (!file_exists($filepath)) {
			$langs->load('errors');
			$this->errors[] = $langs->trans('ErrorFileNotFound', $filepath);
			return -1;
		}

		$separator = getSireneDolGlobalString('CODENAF_CSV_SEPARATOR_TO_USE', ';');
		$enclosure = getSireneDolGlobalString('CODENAF_CSV_ENCLOSURE_TO_USE', '"');
		$escape = getSireneDolGlobalString('CODENAF_CSV_ESCAPE_TO_USE', '\\');
		ini_set('auto_detect_line_endings', 1);    // For MAC compatibility

		$handle = fopen($filepath, "r");
		if ($handle === false) {
			$langs->load('errors');
			$this->errors[] = $langs->trans('ErrorFileNotFound', $filepath);
			return -1;
		}

		$error = 0;
		$num_line = 0;
		$nb_added = 0;
		$this->db->begin();

		$sql = "TRUNCATE TABLE " . MAIN_DB_PREFIX . "c_codenaf";
		$resql = $this->db->query($sql);
		if (!$resql) {
			$this->errors[] = $this->db->lasterror();
			$error++;
		}

		// Insertion des entrées code NAF du fichier
		if (!$error) {
			while (($data = fgetcsv($handle, 4096, $separator, $enclosure, $escape)) !== false) {
				$num_line++;
				if (isset($data[0]) && !empty($data[0]) && isset($data[1]) && !empty($data[1])) {
					$sql = "INSERT INTO " . MAIN_DB_PREFIX . "c_codenaf(code, label, active)";
					$sql .= " VALUES('" . $this->db->escape(strtoupper($data[0])) . "', '" . $this->db->escape($data[1]) . "', 1)";
					$resql = $this->db->query($sql);
					if (!$resql) {
						$this->errors[] = $this->db->lasterror();
						$error++;
						break;
					} else {
						$nb_added++;
					}
				} else {
					$this->errors[] = $langs->trans('SireneErrorCodeNafFetchLine', $num_line, $filepath);
					$error++;
					break;
				}
			}
		}
		fclose($handle);

		if (!$error && !$donotsetversion) {
			// Set current code naf version
			$result = $this->setCurrentVersion($codeNafVersion);
			if ($result < 0) {
				$error++;
			}
		}

		if ($error) {
			$this->db->rollback();
			return -1;
		} else {
			$this->db->commit();
			return $nb_added;
		}
	}

	/**
	 * Do you need to migrate the code naf ?
	 *
	 * @return bool
	 */
	public function needMigrate()
	{
		// Get current version
		$codeNafVersion = $this->getCurrentVersion();
		if ($codeNafVersion < 0) {
			return -1;
		}

		// Get default version depending on date
		$defaultVersion = $this->getDefaultVersion();

		return $codeNafVersion != 0 && $codeNafVersion != $defaultVersion;
	}

	/**
	 * Migrate third parties NAF/APE code from current version to default version depending on date.
	 *
	 * Reads the correspondence CSV (old code ; new code ; multiple choice flag) and,
	 * for each third party whose NAF/APE code (field 'idprof3', stored in column 'ape')
	 * matches an old code:
	 *  - if the correspondence is unique (multiple = 0), replaces it with the new code;
	 *  - if several NAF 2025 codes are possible (multiple = 1), clears the code.
	 * In both cases the complementary field 'sirene_update_date' is reset to NULL so the
	 * Sirene cron re-checks the third party on its next run.
	 *
	 * @return  int|array			<0 if the file/list could not be processed at all,
	 *								otherwise array('updated' => nb of updated third parties, 'errors' => nb of third parties in error)
	 */
	public function migrate()
	{
		global $langs, $user;

		$this->error = '';
		$this->errors = array();
		$langs->load('sirene@sirene');

		// Get current version
		$codeNafVersion = $this->getCurrentVersion();
		if ($codeNafVersion < 0) {
			return -1;
		}

		// Get default version depending on date
		$defaultVersion = $this->getDefaultVersion();

		$code_naf_imported = 0;
		if ($codeNafVersion != $defaultVersion) {
			// Load code naf values for the default version into database
			$result = $this->importCsv($defaultVersion, true);
			if ($result < 0) {
				return -1;
			}
			$code_naf_imported = $result;
		}

		$nb_updated = 0;
		$nb_errors = 0;
		if ($codeNafVersion != 0 && $codeNafVersion != $defaultVersion) {
			$filepath = dol_buildpath('/sirene/install/data/codenaf_mig_' . $codeNafVersion . '_' . $defaultVersion . '.csv', 0);
			if (!file_exists($filepath)) {
				$langs->load('errors');
				$this->errors[] = $langs->trans('ErrorFileNotFound', $filepath);
				return -1;
			}

			require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
			ini_set('auto_detect_line_endings', 1);    // For MAC compatibility

			$handle = fopen($filepath, "r");
			if ($handle === false) {
				$langs->load('errors');
				$this->errors[] = $langs->trans('ErrorFileNotFound', $filepath);
				return -1;
			}

			$separator = getSireneDolGlobalString('CODENAF_CSV_SEPARATOR_TO_USE', ';');
			$enclosure = getSireneDolGlobalString('CODENAF_CSV_ENCLOSURE_TO_USE', '"');
			$escape = getSireneDolGlobalString('CODENAF_CSV_ESCAPE_TO_USE', '\\');

			// 1. Load the migration file into an array indexed by the old NAF code
			$migration = array();
			$num_line = 0;
			while (($data = fgetcsv($handle, 4096, $separator, $enclosure, $escape)) !== false) {
				$num_line++;
				// Columns: old code ; new code ; multiple choice flag. The flag may be '0', so test against '' not with empty().
				if (!isset($data[0]) || $data[0] === '' || !isset($data[2]) || $data[2] === '') {
					$this->errors[] = $langs->trans('SireneErrorCodeNafFetchLine', $num_line, $filepath);
					fclose($handle);
					return -1;
				}

				$old_code = strtoupper(preg_replace('[\W]', '', (string) $data[0]));
				if (empty($old_code)) {
					continue;
				}
				$is_multiple = !empty($data[2]);
				$migration[$old_code] = array(
					// New NAF 2025 code, or empty string when several codes are possible (multiple = 1)
					'new' => $is_multiple ? '' : strtoupper(preg_replace('[\W]', '', (string) (isset($data[1]) ? $data[1] : ''))),
					'multiple' => $is_multiple,
				);
			}
			fclose($handle);

			// 2. List the third parties that have a NAF/APE code (field 'idprof3', stored in column 'ape')
			$sql = "SELECT s.rowid, s.ape";
			$sql .= " FROM " . MAIN_DB_PREFIX . "societe AS s";
			$sql .= " WHERE COALESCE(s.ape, '') != ''";
			$sql .= " AND s.entity IN (" . getEntity('societe') . ")";
			$sql .= " ORDER BY s.rowid ASC";
			$resql = $this->db->query($sql);
			if (!$resql) {
				$this->errors[] = $this->db->lasterror();
				return -1;
			}

			// 3. Parse the result and update the matching third parties directly while browsing the list.
			// No surrounding transaction: Societe::update() is already atomic per third party, and the migration is
			// idempotent (old and new NAF codes are disjoint, cleared "multiple" codes drop out of the list above).
			// A third party in error is counted and skipped without stopping the run, so the whole batch is processed.
			while ($obj = $this->db->fetch_object($resql)) {
				// Normalize the stored code (ignoring dots, spaces and case) to look it up in the migration table
				$code = strtoupper(preg_replace('[\W]', '', (string) $obj->ape));
				if (!isset($migration[$code])) {
					continue; // NAF code not part of the migration table, nothing to do
				}

				$societe = new Societe($this->db);
				$result = $societe->fetch((int) $obj->rowid);
				if ($result <= 0) {
					$this->errors[] = $result < 0 ? $societe->errorsToString() : $langs->trans('ErrorRecordNotFound') . ' (ID : ' . $obj->rowid . ')';
					$nb_errors++;
					continue;
				}
				$societe->oldcopy = clone $societe;

				// Replace (or clear if multiple) the NAF/APE code
				$societe->idprof3 = $migration[$code]['new'];
				if ($migration[$code]['multiple']) {
					// Several NAF 2025 codes are possible: the code has been cleared, so reset the complementary field
					// 'sirene_update_date' to NULL to let the Sirene cron re-check the third party and fill it again.
					$societe->array_options['options_sirene_update_date'] = null;
				}

				if ($societe->update($societe->id, $user) < 0) {
					$this->errors[] = $societe->errorsToString();
					$nb_errors++;
					continue;
				}

				$nb_updated++;
			}
			$this->db->free($resql);
		}

		if (!$nb_errors) {
			// Set current code naf version
			$result = $this->setCurrentVersion($defaultVersion);
			if ($result < 0) {
				$nb_errors++;
			}
		}

		return array('code_naf_imported' => $code_naf_imported, 'updated' => $nb_updated, 'errors' => $nb_errors);
	}

	/**
	 * Method to output saved errors
	 *
	 * @param	string      $separator      Separator between each error
	 * @return	string		                String with errors
	 */
	public function errorsToString($separator = ', ')
	{
		return $this->error . (is_array($this->errors) ? (!empty($this->error) ? $separator : '') . join($separator, $this->errors) : '');
	}
}
