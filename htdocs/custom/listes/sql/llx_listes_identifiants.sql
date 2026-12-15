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


CREATE TABLE llx_listes_identifiants(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL, 
	entity integer DEFAULT 1 NOT NULL, 
	ref varchar(128) DEFAULT 'IDENT-' NOT NULL, 
	fk_type integer DEFAULT 2 NOT NULL, 
	fk_type_mat integer, 
	identifiant varchar(255), 
	password varchar(255), 
	ip varchar(15), 
	lien varchar(255), 
	Info_supp_3 varchar(255), 
	port varchar(19), 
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

-- Multi company id
ALTER TABLE llx_listes_identifiants ADD COLUMN entity integer DEFAULT 1 NOT NULL AFTER ref;
-- Rename column mdp to password
ALTER TABLE llx_listes_identifiants CHANGE COLUMN mdp password VARCHAR(255);-- Auto update tms on each modification
ALTER TABLE llx_listes_identifiants CHANGE COLUMN tms tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
