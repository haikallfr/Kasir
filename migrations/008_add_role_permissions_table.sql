CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role` enum('Owner','Kasir') NOT NULL,
  `page` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_page` (`role`,`page`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
