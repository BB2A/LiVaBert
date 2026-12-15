-- Copyright (C) ---Put here your own copyright and developer email---
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see http://www.gnu.org/licenses/.


CREATE TABLE llx_listes_domiciliations(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL, 
	entity integer DEFAULT 1 NOT NULL, 
	ref varchar(128) DEFAULT 'DOM-' NOT NULL, 
	fk_type integer NOT NULL, 
	fk_banque integer, 
	domiciliation varchar(10), 
	code_banque varchar(5), 
	pad varchar(20), 
	rac varchar(20), 
	bin varchar(6), 
	logic varchar(3), 
	fk_soc integer NOT NULL, 
	description text, 
	date_creation datetime NOT NULL, 
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, 
	fk_user_creat integer NOT NULL, 
	fk_user_modif integer, 
	import_key varchar(14), 
	status integer DEFAULT 4 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;

ALTER TABLE llx_listes_domiciliations ADD COLUMN entity integer DEFAULT 1 NOT NULL AFTER ref;    -- multi company id
ALTER TABLE llx_listes_domiciliations CHANGE COLUMN domiciliation domiciliation VARCHAR(10) NULL DEFAULT NULL ;    -- extand champALTER TABLE llx_listes_domiciliations CHANGE COLUMN tms tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;    -- auto update on each modification
