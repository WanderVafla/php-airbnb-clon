-- Runs once, when the pgsql-data volume is created for the first time.
-- The test suite (phpunit.xml) uses this database so tests never touch the dev data.
CREATE DATABASE airbnb_clone_test;
