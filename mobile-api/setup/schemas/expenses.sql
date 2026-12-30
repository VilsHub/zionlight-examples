-- Table name:expenses
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` int NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `cents` int unsigned NOT NULL,
  `note` varchar(120) NOT NULL,
  `spent_on` date NOT NULL,
  KEY `of_user` (`user_id`, `spent_on`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
