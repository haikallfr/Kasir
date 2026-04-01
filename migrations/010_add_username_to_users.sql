ALTER TABLE `users`
ADD COLUMN `username` VARCHAR(255) NOT NULL AFTER `name`,
ADD UNIQUE KEY `username` (`username`);