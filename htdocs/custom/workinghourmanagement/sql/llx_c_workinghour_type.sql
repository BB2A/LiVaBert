create table llx_c_workinghour_type
(
  rowid   	integer	AUTO_INCREMENT	PRIMARY KEY	NOT NULL,
  code    	varchar(12) NOT NULL,
  label 	varchar(30),
  active  	tinyint DEFAULT 1  NOT NULL
)ENGINE=innodb;

INSERT INTO `llx_c_workinghour_type` (`rowid`, `code`, `label`, `active`) VALUES (1, 'OPENPOST', 'OpenPost', '1');
INSERT INTO `llx_c_workinghour_type` (`rowid`, `code`, `label`, `active`) VALUES (2, 'OPENSTANDBY', 'OpenStandBy', '1');
INSERT INTO `llx_c_workinghour_type` (`rowid`, `code`, `label`, `active`) VALUES (3, 'CLOSEDSTANDBY', 'ClosedStandBy', '1');
INSERT INTO `llx_c_workinghour_type` (`rowid`, `code`, `label`, `active`) VALUES (4, 'CLOSEDPOST', 'ClosedPost', '1');
