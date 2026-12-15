INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'commande', 'BB2A_ORDER_MODIFY_DATEDELIVERY', 'Order update date delivery', 'A order update date delivery', '1830000');
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'commande', 'BB2A_ORDER_MODIFY_DATEPREPADELIVERY', 'Order update date prepa delivery', 'A order update date prepa delivery', '1830001');
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'commande', 'BB2A_ORDER_MODIFY_STATUSPROGRESS', 'Order update progress', 'A order update to progress', '1830002');
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'propal', 'BB2A_RECEIPT_DEPOSIT', 'Update deposit', 'Update to deposit', '1830003');
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'commande', 'BB2A_RECEIPT_DEPOSIT', 'Update deposit', 'Update to deposit', '1830003');
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'commande', 'BB2A_TURNOVER', 'Update turnover', 'Update to turnover', '1830004');
INSERT INTO `llx_c_action_trigger` (`rowid`, `elementtype`, `code`, `label`, `description`, `rang`) VALUES (NULL, 'commande', 'BB2A_ORDER_MODIFY_DATEDELIVERYCONFIRMED', 'Update date delivery confirmed', 'Update to date delivery confirmed', '1830005');

DELETE FROM `llx_c_action_trigger` WHERE code = 'BB2A_ORDER_RECEIPT_DEPOSIT';

--ADD Call trigger IN TABLE