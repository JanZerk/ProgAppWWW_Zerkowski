CREATE TABLE `admin_accounts` (
31   `id` int(10) UNSIGNED NOT NULL,
32   `login` varchar(100) NOT NULL,
33   `email` varchar(254) NOT NULL,
34   `password_hash` varchar(255) NOT NULL,
35   `reset_token_hash` char(64) DEFAULT NULL,
36   `reset_expires_at` datetime DEFAULT NULL,
37   `session_version` int(10) UNSIGNED NOT NULL DEFAULT 1
38 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
