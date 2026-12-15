-- ========================================================================
-- Copyright (C) 2012 	   Florian Henry  <florian.henry@open-concept.pro>
-- Copyright (C) 2022 	   Anthony Berton <anthony.berton@bb2a.fr>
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

RENAME TABLE llx_c_type_domiciliations TO llx_c_listes_domiciliations;
DROP TABLE llx_c_type_dom;
create table llx_c_listes_domiciliations
(
  rowid   	integer	AUTO_INCREMENT	PRIMARY KEY	NOT NULL,
  code    	varchar(12) NOT NULL,
  label 	varchar(30),
  active  	tinyint DEFAULT 1  NOT NULL
)ENGINE=innodb;

INSERT INTO `llx_c_listes_domiciliations` (`rowid`, `code`, `label`, `active`) VALUES (NULL, 'AUCUN', 'AUCUN', '1');
INSERT INTO `llx_c_listes_domiciliations` (`rowid`, `code`, `label`, `active`) VALUES (NULL, 'CBEMV', 'CBEMV', '1');
INSERT INTO `llx_c_listes_domiciliations` (`rowid`, `code`, `label`, `active`) VALUES (NULL, 'CBCLESS', 'Sans contact', '1');