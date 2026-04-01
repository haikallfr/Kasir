-- Step 1: Add the username column allowing NULL initially
ALTER TABLE `users`
ADD COLUMN `username` VARCHAR(255) NULL AFTER `name`;

-- Step 2: Populate the username column with unique values for existing rows
-- Here we use a simple example: 'user' + id, you can customize this logic as needed
UPDATE `users`
SET `username` = CONCAT('user', `id`);

-- Step 3: Alter the username column to NOT NULL
ALTER TABLE `users`
MODIFY COLUMN `username` VARCHAR(255) NOT NULL;

-- Step 4: Add the unique constraint on username
ALTER TABLE `users`
ADD UNIQUE KEY `username` (`username`);
