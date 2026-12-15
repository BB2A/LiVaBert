-- Copyright (C) 2020-2025	Anthony Berton				<anthony.berton@bb2a.fr>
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
-- along with this program.  If not, see https://www.gnu.org/licenses/.


CREATE TABLE llx_listes_spareparts(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	ref varchar(128) NOT NULL,
	fk_supplier integer,
	ref_supplier varchar(128),
	label varchar(255) NOT NULL,
	fk_sparepartproduct integer,
	description text,
	qty real NOT NULL,
	qty_delivry real,
	qty_total real NOT NULL,
	fk_warehouse integer NOT NULL,
	fk_soc integer,
	fk_product integer,
	product_AssetNumber varchar(255),
	emergency tinyint (1),
	note_public text,
	note_private text,
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	fk_user_creat integer NOT NULL,
	fk_user_modif integer,
	last_main_doc varchar(255),
	import_key varchar(14),
	model_pdf varchar(255),
	status integer NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;ALTER TABLE llx_listes_spareparts CHANGE COLUMN tms tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;    -- auto update on each modification
