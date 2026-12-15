-- Multismtp - Upgrade to 14.4.20
-- Played at EVERY activation, after llx_user2smtp.sql and the older update files: each statement must be harmless when replayed.
-- Secrets are now stored encrypted with dolEncrypt() (dolcrypt:...): the encrypted value is longer than the clear one.
-- The clear values already stored are encrypted by modMultismtp::init() (Multismtp::encryptStoredSecrets()).

ALTER TABLE llx_user2smtp MODIFY COLUMN smtp_pw VARCHAR(1400) NULL;
ALTER TABLE llx_user2smtp MODIFY COLUMN smtp_oauth_secret VARCHAR(1400) NULL;
ALTER TABLE llx_user2smtp MODIFY COLUMN imap_pw VARCHAR(1400) NULL;
ALTER TABLE llx_user2smtp MODIFY COLUMN imap_oauth_secret VARCHAR(1400) NULL;
