<?php
/* Copyright (C) 2026 Open-DSI <info@open-dsi.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

/**
 * \file    htdocs/custom/multismtp/test/phpunit/MultismtpSecretsTest.php
 * \ingroup multismtp
 * \brief   Chiffrement en base des mots de passe et secrets OAuth SMTP/IMAP (issue #9).
 *
 * Toutes les écritures ont lieu dans la transaction ouverte par CommonClassTest et annulée à la fin.
 *
 * Lancer (conteneur du banc) :
 *   docker exec 2026-dolibarr-1 phpunit htdocs/custom/multismtp/test/phpunit/MultismtpSecretsTest.php
 */

global $conf, $user, $langs, $db;

require_once dirname(__FILE__).'/../../../../master.inc.php';
require_once dirname(__FILE__).'/../../../../../test/phpunit/CommonClassTest.class.php';
dol_include_once('/multismtp/class/Multismtp.class.php');
dol_include_once('/multismtp/lib/multismtp.php');
dol_include_once('/multismtp/class/actions_multismtp.class.php');
require_once DOL_DOCUMENT_ROOT.'/core/class/CMailFile.class.php';

if (empty($user->id)) {
	if ($user->fetch(1) <= 0) {
		print "Cannot load admin user 1\n";
		exit(1);
	}
}
$conf->global->MAIN_DISABLE_ALL_MAILS = 1;

/**
 * Tests du chiffrement des secrets SMTP/IMAP stockés dans llx_user2smtp.
 *
 * @backupGlobals         disabled
 * @backupStaticAttributes enabled
 */
class MultismtpSecretsTest extends CommonClassTest
{
	/**
	 * Colonnes qui portent un secret
	 *
	 * @var string[]
	 */
	const SECRET_COLUMNS = array('smtp_pw', 'imap_pw', 'smtp_oauth_secret', 'imap_oauth_secret');

	/**
	 * @return void
	 */
	public static function setUpBeforeClass(): void
	{
		global $db;

		if (!isModEnabled('multismtp')) {
			self::markTestSkipped('Module multismtp must be enabled to run '.static::class);
		}

		parent::setUpBeforeClass();

		$sql = "SELECT CHARACTER_MAXIMUM_LENGTH as len FROM information_schema.COLUMNS";
		$sql .= " WHERE TABLE_SCHEMA = '".$db->escape($db->database_name)."'";
		$sql .= " AND TABLE_NAME = '".$db->escape(MAIN_DB_PREFIX."user2smtp")."' AND COLUMN_NAME = 'smtp_pw'";
		$resql = $db->query($sql);
		$obj = $resql ? $db->fetch_object($resql) : null;
		self::assertGreaterThanOrEqual(1400, (int) ($obj->len ?? 0), 'Column smtp_pw must be VARCHAR(1400): disable/enable the module to apply sql/update_14.4.20.sql');
	}

	/**
	 * Restore the globals saved by CommonClassTest
	 *
	 * @return void
	 */
	private function restoreGlobals()
	{
		global $conf, $user, $langs, $db;
		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;
	}

	/**
	 * Read the raw values of the secret columns for a user
	 *
	 * @param	int		$fk_user	User id
	 * @return	array				column => raw value
	 */
	private function readRawSecrets($fk_user)
	{
		global $db;

		$sql = "SELECT ".implode(', ', self::SECRET_COLUMNS)." FROM ".MAIN_DB_PREFIX."user2smtp WHERE fk_user = ".((int) $fk_user);
		$resql = $db->query($sql);
		$this->assertNotFalse($resql, (string) $db->lasterror());
		$obj = $db->fetch_object($resql);
		$this->assertNotEmpty($obj, 'Row llx_user2smtp must exist for user '.$fk_user);

		$raw = array();
		foreach (self::SECRET_COLUMNS as $column) {
			$raw[$column] = $obj->$column;
		}
		return $raw;
	}

	/**
	 * Build a Multismtp object for the current user with the given secrets
	 *
	 * @param	array		$secrets	column => clear value
	 * @return	Multismtp
	 */
	private function buildMultismtp(array $secrets)
	{
		global $db, $user;

		$multismtp = new Multismtp($db);
		$multismtp->fk_user = $user->id;
		$multismtp->smtp_id = 'phpunit@example.com';
		$multismtp->imap_id = 'phpunit@example.com';
		foreach ($secrets as $column => $value) {
			$multismtp->$column = $value;
		}
		return $multismtp;
	}

	/**
	 * Clear values used by the tests (with characters that must survive the round trip)
	 *
	 * @return array
	 */
	private function sampleSecrets()
	{
		return array(
			'smtp_pw' => 'smtp"pass<word>&é',
			'imap_pw' => "imap'pass word",
			'smtp_oauth_secret' => 'smtp-oauth-secret-123',
			'imap_oauth_secret' => 'imap-oauth-secret-456',
		);
	}

	/**
	 * update() must store the four secrets encrypted
	 *
	 * @return void
	 */
	public function testUpdateStoresSecretsEncrypted()
	{
		global $user;
		$this->restoreGlobals();

		$multismtp = $this->buildMultismtp($this->sampleSecrets());
		$this->assertTrue($multismtp->update());

		foreach ($this->readRawSecrets($user->id) as $column => $raw) {
			$this->assertStringStartsWith('dolcrypt:', (string) $raw, $column.' must be encrypted in database');
		}
	}

	/**
	 * fetch() must return the clear values
	 *
	 * @depends testUpdateStoresSecretsEncrypted
	 * @return void
	 */
	public function testFetchDecryptsSecrets()
	{
		global $db, $user;
		$this->restoreGlobals();

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		foreach ($this->sampleSecrets() as $column => $clear) {
			$this->assertSame($clear, $multismtp->$column, $column.' must be decrypted by fetch()');
		}
	}

	/**
	 * A row saved before the upgrade (clear values) is still readable
	 *
	 * @depends testFetchDecryptsSecrets
	 * @return void
	 */
	public function testFetchReadsLegacyClearSecrets()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->storeClearSecrets($user->id, $this->sampleSecrets());

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		foreach ($this->sampleSecrets() as $column => $clear) {
			$this->assertSame($clear, $multismtp->$column, $column.' in clear must be read as is');
		}
	}

	/**
	 * The catch-up encrypts the clear values, and a second run changes nothing
	 *
	 * @depends testFetchReadsLegacyClearSecrets
	 * @return void
	 */
	public function testEncryptStoredSecretsIsIdempotent()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->storeClearSecrets($user->id, $this->sampleSecrets());

		$multismtp = new Multismtp($db);
		$result = $multismtp->encryptStoredSecrets();
		$this->assertGreaterThanOrEqual(1, $result, (string) $multismtp->error);

		$rawAfterFirstRun = $this->readRawSecrets($user->id);
		foreach ($rawAfterFirstRun as $column => $raw) {
			$this->assertStringStartsWith('dolcrypt:', (string) $raw, $column.' must be encrypted by the catch-up');
		}

		$result = $multismtp->encryptStoredSecrets();
		$this->assertSame(0, $result, 'Second run must not update any row');
		$this->assertSame($rawAfterFirstRun, $this->readRawSecrets($user->id), 'Second run must not encrypt twice');

		$check = new Multismtp($db);
		$this->assertTrue($check->fetch($user));
		foreach ($this->sampleSecrets() as $column => $clear) {
			$this->assertSame($clear, $check->$column, $column.' must still be readable after the catch-up');
		}
	}

	/**
	 * When dolEncrypt() cannot encrypt, the catch-up reports an error and writes nothing
	 *
	 * @return void
	 */
	public function testEncryptStoredSecretsReportsEncryptionFailure()
	{
		global $db, $user, $dolibarr_disable_dolcrypt_for_debug;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$this->storeClearSecrets($user->id, $this->sampleSecrets());
		$rawBefore = $this->readRawSecrets($user->id);

		$saved = $dolibarr_disable_dolcrypt_for_debug;
		$dolibarr_disable_dolcrypt_for_debug = 1;
		try {
			$multismtp = new Multismtp($db);
			$result = $multismtp->encryptStoredSecrets();
		} finally {
			$dolibarr_disable_dolcrypt_for_debug = $saved;
		}

		$this->assertLessThan(0, $result, 'Catch-up must fail when dolEncrypt() returns the clear value');
		$this->assertNotEmpty($multismtp->error, 'Catch-up failure must set an error');
		$this->assertSame($rawBefore, $this->readRawSecrets($user->id), 'Nothing must be written when the catch-up fails');
	}

	/**
	 * When dolEncrypt() cannot encrypt, update() refuses to store the secrets in clear
	 *
	 * @return void
	 */
	public function testUpdateRefusesToStoreClearSecrets()
	{
		global $user, $dolibarr_disable_dolcrypt_for_debug;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$rawBefore = $this->readRawSecrets($user->id);

		$saved = $dolibarr_disable_dolcrypt_for_debug;
		$dolibarr_disable_dolcrypt_for_debug = 1;
		$thrown = false;
		try {
			$this->buildMultismtp($this->sampleSecrets())->update();
		} catch (Exception $e) {
			$thrown = true;
		} finally {
			$dolibarr_disable_dolcrypt_for_debug = $saved;
		}

		$this->assertTrue($thrown, 'update() must refuse to store a secret it could not encrypt');
		$this->assertSame($rawBefore, $this->readRawSecrets($user->id), 'Nothing must be written when encryption fails');
	}

	/**
	 * A 255 characters secret is stored and read back whole
	 *
	 * @return void
	 */
	public function testSecretOfMaxLengthRoundTrips()
	{
		global $db, $user;
		$this->restoreGlobals();

		$long = str_repeat('é', 5).str_repeat('a', Multismtp::SECRET_MAX_LENGTH - 5);
		$secrets = array_fill_keys(self::SECRET_COLUMNS, $long);
		$this->assertTrue($this->buildMultismtp($secrets)->update());

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		foreach (self::SECRET_COLUMNS as $column) {
			$this->assertSame($long, $multismtp->$column, $column.' must be read back whole');
		}
	}

	/**
	 * A 255 characters secret of 4 bytes characters (the largest encrypted value) is stored and read back whole
	 *
	 * @return void
	 */
	public function testSecretOfMaxLengthMultibyteRoundTrips()
	{
		global $db, $user;
		$this->restoreGlobals();

		$long = str_repeat("\u{1F511}", Multismtp::SECRET_MAX_LENGTH);
		$this->assertSame(Multismtp::SECRET_MAX_LENGTH * 4, strlen($long));
		$secrets = array_fill_keys(self::SECRET_COLUMNS, $long);
		$this->assertTrue($this->buildMultismtp($secrets)->update());

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		foreach (self::SECRET_COLUMNS as $column) {
			$this->assertSame($long, $multismtp->$column, $column.' must be read back whole');
		}
	}

	/**
	 * A secret longer than the limit is refused and nothing is written
	 *
	 * @return void
	 */
	public function testSecretTooLongIsRejected()
	{
		global $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$rawBefore = $this->readRawSecrets($user->id);

		foreach (self::SECRET_COLUMNS as $column) {
			$secrets = $this->sampleSecrets();
			$secrets[$column] = str_repeat('a', Multismtp::SECRET_MAX_LENGTH + 1);
			$multismtp = $this->buildMultismtp($secrets);
			$multismtp->smtp_id = 'changed@example.com';

			$thrown = false;
			try {
				$multismtp->update();
			} catch (Exception $e) {
				$thrown = true;
				$this->assertStringNotContainsString('ErrorMultismtpSecretTooLong', $e->getMessage(), 'Error message must be translated');
				$this->assertStringNotContainsString('MultismtpSecretField_', $e->getMessage(), 'Field name must be translated');
			}
			$this->assertTrue($thrown, 'Too long '.$column.' must be refused');
			$this->assertSame($rawBefore, $this->readRawSecrets($user->id), 'Nothing must be written when '.$column.' is too long');
		}
	}

	/**
	 * Store, for the four secrets, values encrypted with another key (instance unique id changed)
	 *
	 * @param	int		$fk_user	User id
	 * @return	array				column => raw value stored
	 */
	private function storeSecretsEncryptedWithOtherKey($fk_user)
	{
		$raw = array();
		foreach ($this->sampleSecrets() as $column => $clear) {
			$raw[$column] = dolEncrypt($clear, 'another-instance-unique-id-'.$column);
		}
		$this->storeClearSecrets($fk_user, $raw);
		return $raw;
	}

	/**
	 * A secret encrypted with another key is reported unreadable, never returned as garbage
	 *
	 * @return void
	 */
	public function testFetchReportsSecretsEncryptedWithAnotherKey()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$this->storeSecretsEncryptedWithOtherKey($user->id);

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		foreach (self::SECRET_COLUMNS as $column) {
			$this->assertSame('', $multismtp->$column, $column.' unreadable must be returned empty');
		}
		$this->assertEqualsCanonicalizing(self::SECRET_COLUMNS, $multismtp->unreadable_secrets);
	}

	/**
	 * Saving without typing the secret again keeps the unreadable value as is (recoverable with the old key)
	 *
	 * @return void
	 */
	public function testUpdateKeepsUnreadableSecretsUntouched()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$raw = $this->storeSecretsEncryptedWithOtherKey($user->id);

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		$multismtp->imap_pw = 'typed-again';
		$this->assertTrue($multismtp->update());

		$after = $this->readRawSecrets($user->id);
		foreach (array('smtp_pw', 'smtp_oauth_secret', 'imap_oauth_secret') as $column) {
			$this->assertSame($raw[$column], $after[$column], $column.' not typed again must be kept untouched');
		}

		$check = new Multismtp($db);
		$this->assertTrue($check->fetch($user));
		$this->assertSame('typed-again', $check->imap_pw, 'A secret typed again replaces the unreadable one');
		$this->assertNotContains('imap_pw', $check->unreadable_secrets);
	}

	/**
	 * Every sql/ file is replayed at each activation: none may shrink a secret column below the encrypted size,
	 * otherwise the next activation fails (strict mode) or truncates the encrypted secrets (non strict mode)
	 *
	 * @return void
	 */
	public function testNoSqlFileShrinksSecretColumns()
	{
		$files = glob(dirname(__FILE__).'/../../sql/*.sql');
		$this->assertNotEmpty($files);
		foreach ($files as $file) {
			$content = file_get_contents($file);
			foreach (self::SECRET_COLUMNS as $column) {
				$matches = array();
				// ADD COLUMN is ignored when the column exists (and widened by update_14.4.20.sql otherwise): only MODIFY shrinks it
				preg_match_all('/MODIFY\s+(?:COLUMN\s+)?'.$column.'\s+VARCHAR\s*\(\s*(\d+)\s*\)/i', $content, $matches);
				foreach ($matches[1] as $size) {
					$this->assertGreaterThanOrEqual(1400, (int) $size, basename($file).' sets '.$column.' to VARCHAR('.$size.')');
				}
			}
		}
	}

	/**
	 * The form shows nothing when no secret is stored, and a fixed mask otherwise
	 *
	 * @return void
	 */
	public function testMaskSecret()
	{
		$this->assertSame('', multismtpMaskSecret(''));
		$this->assertSame('', multismtpMaskSecret(null));
		$this->assertSame('************', multismtpMaskSecret('x'));
		$this->assertSame('************', multismtpMaskSecret(str_repeat('a', 200)), 'Mask length must not reveal the secret length');
		$this->assertSame('************', multismtpMaskSecret('0'), "A '0' secret is a secret");
	}

	/**
	 * Only an empty value, or the exact mask when a secret is stored, keeps the stored secret: anything else is the new
	 * value (a value made only of '*' is then refused by update(), see testSecretMadeOnlyOfStarsIsRejected())
	 *
	 * @return void
	 */
	public function testResolvePostedSecret()
	{
		$this->assertSame('stored', multismtpResolvePostedSecret('', 'stored'));
		$this->assertSame('stored', multismtpResolvePostedSecret(null, 'stored'));
		$this->assertSame('stored', multismtpResolvePostedSecret('************', 'stored'), 'The mask sent back keeps the stored secret');
		$this->assertSame('***', multismtpResolvePostedSecret('***', 'stored'), 'Only the exact mask keeps the stored secret');
		$this->assertSame('******', multismtpResolvePostedSecret('******', 'stored'));
		$this->assertSame('*************', multismtpResolvePostedSecret('*************', 'stored'));
		$this->assertSame('a*b', multismtpResolvePostedSecret('a*b', 'stored'));
		$this->assertSame('new"<pass>', multismtpResolvePostedSecret('new"<pass>', 'stored'));
		$this->assertSame('0', multismtpResolvePostedSecret('0', 'stored'));
		$this->assertSame('', multismtpResolvePostedSecret('', ''));
		$this->assertSame('', multismtpResolvePostedSecret('', null));
		$this->assertSame('************', multismtpResolvePostedSecret('************', null), 'The mask with nothing stored is a new value (refused by update())');
		$this->assertSame('************', multismtpResolvePostedSecret('************', ''));
	}

	/**
	 * A secret made only of '*' is refused with a translated message and nothing is written, whatever the field
	 *
	 * @return void
	 */
	public function testSecretMadeOnlyOfStarsIsRejected()
	{
		global $langs, $user;
		$this->restoreGlobals();
		$langs->load('multismtp@multismtp');

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$rawBefore = $this->readRawSecrets($user->id);

		foreach (self::SECRET_COLUMNS as $column) {
			foreach (array('*', '******', '************') as $stars) {
				$secrets = $this->sampleSecrets();
				$secrets[$column] = $stars;
				$multismtp = $this->buildMultismtp($secrets);
				$multismtp->smtp_id = 'changed@example.com';

				$thrown = false;
				try {
					$multismtp->update();
				} catch (Exception $e) {
					$thrown = true;
					$this->assertStringNotContainsString('ErrorMultismtpSecretOnlyStars', $e->getMessage(), 'Error message must be translated');
					$this->assertStringNotContainsString('MultismtpSecretField_', $e->getMessage(), 'Field name must be translated');
				}
				$this->assertTrue($thrown, $column." made of '".$stars."' must be refused");
				$this->assertSame($rawBefore, $this->readRawSecrets($user->id), 'Nothing must be written when '.$column." is '".$stars."'");
			}
		}
	}

	/**
	 * Same sequence as the email tab of the user (user.php): fetch, value posted back, update.
	 * The mask or an empty field keeps the stored secrets without error; '******' is refused and changes nothing.
	 *
	 * @return void
	 */
	public function testPostedValueRoundTrip()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());

		foreach (array(multismtpMaskSecret('x'), '') as $posted) {
			$multismtp = new Multismtp($db);
			$this->assertTrue($multismtp->fetch($user));
			foreach (self::SECRET_COLUMNS as $column) {
				$multismtp->$column = multismtpResolvePostedSecret($posted, $multismtp->$column);
			}
			$this->assertTrue($multismtp->update(), "Posting '".$posted."' must be accepted");
			// Each update() encrypts again with a random IV: compare the clear values
			$multismtp = new Multismtp($db);
			$this->assertTrue($multismtp->fetch($user));
			foreach ($this->sampleSecrets() as $column => $clear) {
				$this->assertSame($clear, $multismtp->$column, $column." must be kept when '".$posted."' is posted");
			}
		}

		$rawBefore = $this->readRawSecrets($user->id);
		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		$multismtp->smtp_pw = multismtpResolvePostedSecret('******', $multismtp->smtp_pw);
		$thrown = false;
		try {
			$multismtp->update();
		} catch (Exception $e) {
			$thrown = true;
		}
		$this->assertTrue($thrown, "Posting '******' must be refused");
		$this->assertSame($rawBefore, $this->readRawSecrets($user->id), "Posting '******' must not change the stored secrets");
	}

	/**
	 * clearSecret() erases the stored secret, an unreadable one included (otherwise written back as is)
	 *
	 * @return void
	 */
	public function testClearSecretErasesStoredValue()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$this->storeSecretsEncryptedWithOtherKey($user->id);

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		$multismtp->clearSecret('smtp_pw');
		$multismtp->clearSecret('imap_pw');
		$this->assertTrue($multismtp->update());

		$after = $this->readRawSecrets($user->id);
		$this->assertNull($after['smtp_pw'], 'Erased unreadable smtp_pw must be NULL');
		$this->assertNull($after['imap_pw'], 'Erased unreadable imap_pw must be NULL');
		$this->assertNotNull($after['smtp_oauth_secret'], 'A secret not erased is kept');

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		$multismtp->clearSecret('smtp_pw');
		$this->assertTrue($multismtp->update());
		$this->assertNull($this->readRawSecrets($user->id)['smtp_pw'], 'Erased readable smtp_pw must be NULL');
	}

	/**
	 * Changing the OAuth provider drops an unreadable secret: clearSecret() then the value typed for the new provider
	 *
	 * @return void
	 */
	public function testClearSecretThenNewValueReplacesUnreadable()
	{
		global $db, $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$this->storeSecretsEncryptedWithOtherKey($user->id);

		$multismtp = new Multismtp($db);
		$this->assertTrue($multismtp->fetch($user));
		$multismtp->clearSecret('imap_oauth_secret');
		$multismtp->imap_oauth_secret = 'secret-of-the-new-provider';
		$multismtp->clearSecret('smtp_oauth_secret');
		$this->assertTrue($multismtp->update());

		$check = new Multismtp($db);
		$this->assertTrue($check->fetch($user));
		$this->assertSame('secret-of-the-new-provider', $check->imap_oauth_secret);
		$this->assertNull($this->readRawSecrets($user->id)['smtp_oauth_secret'], 'Unreadable secret dropped without a new value must be NULL');
		$this->assertNotContains('imap_oauth_secret', $check->unreadable_secrets);
		$this->assertNotContains('smtp_oauth_secret', $check->unreadable_secrets);
	}

	/**
	 * Fetch the current user's account with complete SMTP and IMAP settings (password authentication)
	 *
	 * @return Multismtp
	 */
	private function fetchCompleteAccount()
	{
		global $db, $user;

		$multismtp = $this->buildMultismtp($this->sampleSecrets());
		$multismtp->smtp_server = 'smtp.example.com';
		$multismtp->smtp_port = 587;
		$multismtp->smtp_auth_type = 'LOGIN';
		$multismtp->imap_server = 'imap.example.com';
		$multismtp->imap_port = 993;
		$multismtp->imap_auth_type = 'LOGIN';
		$this->assertTrue($multismtp->update());

		return $multismtp;
	}

	/**
	 * The unreadable secret actually used by a complete account is reported, so that the mail is not sent another way
	 *
	 * @return void
	 */
	public function testUnreadableSecretInUse()
	{
		global $conf, $db, $user;
		$this->restoreGlobals();

		// Shared IMAP server: without it the per-user IMAP server is not saved (issue #16)
		$saved = array();
		foreach (array('MULTISMTP_ALLOW_CHANGESERVER' => 1, 'MULTISMTP_IMAP_CONF_SERVER' => 'imap.example.com', 'MULTISMTP_IMAP_CONF_PORT' => 993) as $key => $value) {
			$saved[$key] = $conf->global->$key ?? null;
			$conf->global->$key = $value;
		}
		try {
			$this->fetchCompleteAccount();
			$multismtp = new Multismtp($db);
			$this->assertTrue($multismtp->fetch($user));
			$this->assertSame('', $multismtp->getUnreadableSecretInUse('smtp'), 'Readable password: nothing to report');
			$this->assertSame('', $multismtp->getUnreadableSecretInUse('imap'));

			$this->storeSecretsEncryptedWithOtherKey($user->id);
			$multismtp = new Multismtp($db);
			$this->assertTrue($multismtp->fetch($user));
			$this->assertSame('smtp_pw', $multismtp->getUnreadableSecretInUse('smtp'));
			$this->assertSame('imap_pw', $multismtp->getUnreadableSecretInUse('imap'));
		} finally {
			foreach ($saved as $key => $value) {
				$conf->global->$key = $value;
			}
		}
	}

	/**
	 * The sendMail hook cancels the sending when the SMTP secret of the user is unreadable, with an explicit error
	 *
	 * @return void
	 */
	public function testSendMailHookBlocksUnreadableSmtpSecret()
	{
		global $conf, $db;
		$this->restoreGlobals();

		$saved = array();
		foreach (array('MULTISMTP_SMTP_ENABLED' => 1, 'MAIN_MAIL_SENDMODE' => 'smtps', 'MAIN_MAIL_SENDMODE_TICKET' => 'smtps') as $key => $value) {
			$saved[$key] = $conf->global->$key ?? null;
			$conf->global->$key = $value;
		}
		Multismtp::$smtpUnreadableSecret = 'smtp_pw';
		try {
			$hook = new ActionsMultismtp($db);
			$action = '';

			// Sent with the general SMTP setup, that the personal account replaces: cancelled
			$mailfile = new CMailFile('Subject', 'to@example.com', 'from@example.com', 'Body');
			$this->assertSame(-1, $hook->sendMail(array(), $mailfile, $action, null), 'Sending must be cancelled');
			$this->assertNotEmpty($mailfile->errors);
			$this->assertStringNotContainsString('ErrorMultismtp', implode(' ', $mailfile->errors), 'Error must be translated');

			// A context with its own SMTP setup (here tickets) never uses the personal account: not blocked
			$mailfile = new CMailFile('Subject', 'to@example.com', 'from@example.com', 'Body', array(), array(), array(), '', '', 0, 0, '', '', '', '', 'ticket');
			$this->assertSame(0, $hook->sendMail(array(), $mailfile, $action, null), 'A context with its own SMTP setup must not be blocked');

			// PHP mail() function: no SMTP password is used, not blocked
			$conf->global->MAIN_MAIL_SENDMODE = 'mail';
			$mailfile = new CMailFile('Subject', 'to@example.com', 'from@example.com', 'Body');
			$this->assertSame(0, $hook->sendMail(array(), $mailfile, $action, null), 'Sending with mail() must not be blocked');
		} finally {
			Multismtp::$smtpUnreadableSecret = '';
			foreach ($saved as $key => $value) {
				$conf->global->$key = $value;
			}
		}
	}

	/**
	 * The copy into the IMAP sent folder fails with an explicit error when the IMAP secret is unreadable
	 *
	 * @return void
	 */
	public function testSaveMailRefusesUnreadableImapSecret()
	{
		global $conf, $db, $user, $langs;
		$this->restoreGlobals();

		// Shared IMAP server: without it the per-user IMAP server is not saved (issue #16)
		$saved = array();
		foreach (array('MULTISMTP_IMAP_CONF_SERVER' => 'imap.example.com', 'MULTISMTP_IMAP_CONF_PORT' => 993) as $key => $value) {
			$saved[$key] = $conf->global->$key ?? null;
			$conf->global->$key = $value;
		}
		try {
			$this->fetchCompleteAccount();
			$this->storeSecretsEncryptedWithOtherKey($user->id);
			$multismtp = new Multismtp($db);
			$this->assertTrue($multismtp->fetch($user));

			$mailfile = new CMailFile('Subject', 'to@example.com', 'from@example.com', 'Body');
			$this->assertFalse($multismtp->saveMail($mailfile));
			$this->assertStringContainsString($langs->trans('MultismtpSecretField_imap_pw'), implode(' ', $multismtp->errors), 'Error must name the unreadable IMAP password, not a connection failure');
			$this->assertStringNotContainsString('ErrorMultismtp', implode(' ', $multismtp->errors), 'Error must be translated');
		} finally {
			foreach ($saved as $key => $value) {
				$conf->global->$key = $value;
			}
		}
	}

	/**
	 * A password starting with "dolcrypt:" is refused: dolEncrypt() would take it as already encrypted and store it in clear
	 *
	 * @return void
	 */
	public function testSecretStartingWithDolcryptIsRefused()
	{
		global $user;
		$this->restoreGlobals();

		$this->assertTrue($this->buildMultismtp($this->sampleSecrets())->update());
		$rawBefore = $this->readRawSecrets($user->id);

		$secrets = $this->sampleSecrets();
		$secrets['smtp_pw'] = 'dolcrypt:AES-256-CTR:x';
		$thrown = false;
		try {
			$this->buildMultismtp($secrets)->update();
		} catch (Exception $e) {
			$thrown = true;
			$this->assertStringNotContainsString('ErrorMultismtp', $e->getMessage(), 'Error must be translated');
		}
		$this->assertTrue($thrown, 'A password starting with dolcrypt: must be refused');
		$this->assertSame($rawBefore, $this->readRawSecrets($user->id), 'Nothing must be written');
	}

	/**
	 * Store clear values directly, as the module did before the upgrade
	 *
	 * @param	int		$fk_user	User id
	 * @param	array	$secrets	column => clear value
	 * @return	void
	 */
	private function storeClearSecrets($fk_user, array $secrets)
	{
		global $db;

		$set = array();
		foreach ($secrets as $column => $value) {
			$set[] = $column." = '".$db->escape($value)."'";
		}
		$sql = "UPDATE ".MAIN_DB_PREFIX."user2smtp SET ".implode(', ', $set)." WHERE fk_user = ".((int) $fk_user);
		$this->assertNotFalse($db->query($sql), (string) $db->lasterror());
	}
}
