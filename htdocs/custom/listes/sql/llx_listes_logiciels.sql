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


CREATE TABLE llx_listes_logiciels(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL, 
	entity integer DEFAULT 1 NOT NULL, 
	ref varchar(128) DEFAULT 'LOGI-' NOT NULL, 
	fk_type integer DEFAULT 1 NOT NULL, 
	fk_type_mat integer DEFAULT 1 NOT NULL, 
	label varchar(255), 
	type_licence varchar(255), 
	num_licence varchar(128), 
	version varchar(128), 
	log_tiers varchar(255), 
	log_tiers_version varchar(128), 
	fk_install_par integer, 
	install_date date, 
	fk_soc integer NOT NULL, 
	port varchar(20), 
	description text, 
	date_creation datetime NOT NULL, 
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, 
	fk_user_creat integer NOT NULL, 
	fk_user_modif integer, 
	import_key varchar(14), 
	status integer DEFAULT 4 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;

ALTER TABLE llx_listes_logiciels ADD COLUMN entity integer DEFAULT 1 NOT NULL AFTER ref;    -- multi company id
ALTER TABLE llx_listes_logiciels CHANGE COLUMN tms tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;    -- auto update on each modification