-- PARFUMANTO - Optional local database reset
--
-- WARNING: This operation permanently deletes group6_store,
-- including registered users, products and order records.
--
-- Before proceeding:
-- 1. Export the existing database using phpMyAdmin.
-- 2. Confirm that this is the local development database.
-- 3. Verify that database.sql is available for reinstallation.
--
-- After resetting, import database.sql from the project root.
-- Do not use this script to repair a missing individual table.

DROP DATABASE IF EXISTS `group6_store`;
