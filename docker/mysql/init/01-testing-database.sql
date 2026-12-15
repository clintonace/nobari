-- Runs once, when the mysql-data volume is first created.
-- Pest uses this database so tests never touch the development data in `nobari`.
CREATE DATABASE IF NOT EXISTS `nobari_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON `nobari_testing`.* TO 'nobari'@'%';
FLUSH PRIVILEGES;
