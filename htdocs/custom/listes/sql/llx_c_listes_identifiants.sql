-- ========================================================================
-- Copyright (C) 2012 	   Florian Henry  <florian.henry@open-concept.pro>
-- Copyright (C) 2022-2026 Anthony Berton <anthony.berton@bb2a.fr>
--
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program. If not, see <https://www.gnu.org/licenses/>.
--
-- ========================================================================

RENAME TABLE llx_c_type_identifiants TO llx_c_listes_identifiants;
DROP TABLE llx_c_identifiant;
create table llx_c_listes_identifiants
(
  rowid   	integer	AUTO_INCREMENT	PRIMARY KEY	NOT NULL,
  code    	varchar(12) NOT NULL,
  label 	varchar(30) NOT NULL,
  doublon	tinyint DEFAULT 0,
  mat_oblig	tinyint DEFAULT 0,
  identifiant_nospace	tinyint DEFAULT 0,
  default_password  varchar(255) DEFAULT NULL,
  link	varchar(255) DEFAULT NULL,
  default_port  varchar(10) DEFAULT NULL,
  active  	tinyint DEFAULT 1  NOT NULL
)ENGINE=innodb;

ALTER TABLE `llx_c_listes_identifiants` ADD `identifiant_nospace` tinyint NULL DEFAULT 0 AFTER `mat_oblig`;
ALTER TABLE `llx_c_listes_identifiants` ADD `default_password` VARCHAR(255) NULL DEFAULT NULL AFTER `identifiant_nospace`;
ALTER TABLE `llx_c_listes_identifiants` ADD `link` VARCHAR(255) NULL DEFAULT NULL AFTER `default_password`;
ALTER TABLE `llx_c_listes_identifiants` ADD `default_port` VARCHAR(10) NULL DEFAULT NULL AFTER `link`;
