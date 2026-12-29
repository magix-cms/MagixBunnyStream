CREATE TABLE IF NOT EXISTS `mc_bunnystream_config` (
    `id_bs` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `library_id_bs` VARCHAR(50) NOT NULL,
    `apikey_bs` VARCHAR(255) NOT NULL,
    `cdn_hostname_bs` VARCHAR(180) NULL DEFAULT NULL,
    `token_key_bs` VARCHAR(255) NULL DEFAULT NULL,
    `token_ttl_bs` INT UNSIGNED NOT NULL DEFAULT 7200,
    `date_register` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `date_update` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_bs`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mc_bunnystream_item` (
    `id_bs_item` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `item_type` VARCHAR(50) NOT NULL DEFAULT 'product',
    `item_id` INT UNSIGNED NOT NULL,
    `name_bs` VARCHAR(255) NULL DEFAULT NULL,
    `video_guid_bs` VARCHAR(64) NOT NULL,
    `visibility_bs` ENUM('public','draft','private') NOT NULL DEFAULT 'private',
    `thumbnail_url_bs` VARCHAR(255) NULL DEFAULT NULL,
    `status_bs` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `order_bs` INT UNSIGNED NOT NULL DEFAULT 0,
    `date_register` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_bs_item`),
    KEY `idx_bs_item` (`item_type`, `item_id`, `order_bs`),
    KEY `idx_bs_item_front` (`item_type`, `item_id`, `visibility_bs`, `order_bs`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
