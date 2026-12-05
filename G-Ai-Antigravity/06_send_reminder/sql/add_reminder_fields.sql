USE `ranjith_personal`;

ALTER TABLE `diary`
    ADD COLUMN `days_before` INT NOT NULL DEFAULT 1 AFTER `event`,
    ADD COLUMN `reminder_sent_date` DATE NULL DEFAULT NULL AFTER `days_before`,
    ADD COLUMN `reminder_sent_time` TIME NULL DEFAULT NULL AFTER `reminder_sent_date`;
