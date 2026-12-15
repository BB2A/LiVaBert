INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'goals@goals', 'GOALS_CREATE', 'Goal create', 'A goals is created', '18300540') ON DUPLICATE KEY UPDATE `elementtype`='goals@goals';
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'goals@goals', 'GOALS_VALIDATE', 'Goal validate', 'A goals is validate', '18300541') ON DUPLICATE KEY UPDATE `elementtype`='goals@goals';
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'goals@goals', 'GOALS_MODIFY', 'Goal update', 'A goals is updated', '18300542') ON DUPLICATE KEY UPDATE `elementtype`='goals@goals';
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'goals@goals', 'GOALS_SENTBYMAIL', 'Goal send by mail', 'A goals is send by mail', '18300543') ON DUPLICATE KEY UPDATE `elementtype`='goals@goals';
--ADD Call trigger IN TABLE

DELETE FROM `llx_c_action_trigger` WHERE `elementtype` = 'goals';

UPDATE `dolibarr`.`llx_actioncomm` SET `elementtype` = 'goals@goals' WHERE (`elementtype` = 'goals' OR `elementtype` = 'goals_goals');