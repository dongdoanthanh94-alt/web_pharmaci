\set ON_ERROR_STOP on
\prompt -s 'Password for the pharmacare database user: ' db_password

SELECT format(
    CASE
        WHEN EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'pharmacare')
            THEN 'ALTER ROLE pharmacare LOGIN PASSWORD %L'
        ELSE 'CREATE ROLE pharmacare LOGIN PASSWORD %L'
    END,
    :'db_password'
)
\gexec

SELECT format('CREATE DATABASE pharmacare OWNER pharmacare')
WHERE NOT EXISTS (
    SELECT 1 FROM pg_database WHERE datname = 'pharmacare'
)
\gexec
