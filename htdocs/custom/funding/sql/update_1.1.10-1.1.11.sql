--
-- Script run to make a migration of module version 1.1.10 to module version 1.1.11
--
ALTER TABLE llx_funding_funding ADD COLUMN funfoldoc7 varchar(255) AFTER funfoldoc6;
