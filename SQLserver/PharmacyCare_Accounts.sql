/*
    PharmaCare SQL Server - accounts and roles
    Run this file first in SQL Server Management Studio (SSMS).
    Creates PharmacyCare if needed, then creates account and RBAC tables.
    Does not create any default account or plaintext password.
*/
SET NOCOUNT ON;
SET XACT_ABORT ON;
GO

IF DB_ID(N'PharmacyCare') IS NULL
    EXEC(N'CREATE DATABASE [PharmacyCare]');
GO

USE [PharmacyCare];
GO

BEGIN TRY
    BEGIN TRANSACTION;

    IF OBJECT_ID(N'dbo.roles', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.roles (
            id SMALLINT IDENTITY(1,1) NOT NULL
                CONSTRAINT PK_roles PRIMARY KEY,
            code VARCHAR(30) NOT NULL
                CONSTRAINT UQ_roles_code UNIQUE,
            name NVARCHAR(80) NOT NULL,
            CONSTRAINT CK_roles_code
                CHECK (code IN ('CUSTOMER', 'SALES_STAFF', 'ADMIN'))
        );
    END;

    IF OBJECT_ID(N'dbo.users', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.users (
            id BIGINT IDENTITY(1,1) NOT NULL
                CONSTRAINT PK_users PRIMARY KEY,
            email NVARCHAR(254) NOT NULL
                CONSTRAINT UQ_users_email UNIQUE,
            phone VARCHAR(20) NOT NULL
                CONSTRAINT UQ_users_phone UNIQUE,
            full_name NVARCHAR(150) NOT NULL,
            password_hash NVARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL
                CONSTRAINT DF_users_status DEFAULT ('ACTIVE'),
            created_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_users_created_at DEFAULT (SYSUTCDATETIME()),
            updated_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_users_updated_at DEFAULT (SYSUTCDATETIME()),
            CONSTRAINT CK_users_status
                CHECK (status IN ('ACTIVE', 'LOCKED', 'DISABLED'))
        );
    END;

    IF OBJECT_ID(N'dbo.user_roles', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.user_roles (
            user_id BIGINT NOT NULL,
            role_id SMALLINT NOT NULL,
            assigned_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_user_roles_assigned_at DEFAULT (SYSUTCDATETIME()),
            CONSTRAINT PK_user_roles PRIMARY KEY (user_id, role_id),
            CONSTRAINT FK_user_roles_users FOREIGN KEY (user_id)
                REFERENCES dbo.users(id) ON DELETE CASCADE,
            CONSTRAINT FK_user_roles_roles FOREIGN KEY (role_id)
                REFERENCES dbo.roles(id)
        );
    END;

    IF NOT EXISTS (SELECT 1 FROM dbo.roles WHERE code = 'CUSTOMER')
        INSERT INTO dbo.roles (code, name) VALUES ('CUSTOMER', N'Khách hàng');
    IF NOT EXISTS (SELECT 1 FROM dbo.roles WHERE code = 'SALES_STAFF')
        INSERT INTO dbo.roles (code, name) VALUES ('SALES_STAFF', N'Nhân viên bán hàng');
    IF NOT EXISTS (SELECT 1 FROM dbo.roles WHERE code = 'ADMIN')
        INSERT INTO dbo.roles (code, name) VALUES ('ADMIN', N'Quản trị viên');

    COMMIT TRANSACTION;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
GO

SELECT
    (SELECT COUNT(*) FROM dbo.roles) AS role_count,
    (SELECT COUNT(*) FROM dbo.users) AS account_count;
GO

/*
    Add a role to an existing account (replace the email and role code):

    INSERT INTO dbo.user_roles (user_id, role_id)
    SELECT u.id, r.id
    FROM dbo.users AS u
    CROSS JOIN dbo.roles AS r
    WHERE u.email = N'admin@example.com'
      AND r.code = 'ADMIN'
      AND NOT EXISTS (
          SELECT 1 FROM dbo.user_roles ur
          WHERE ur.user_id = u.id AND ur.role_id = r.id
      );

    Store a BCrypt hash in password_hash, never a plaintext password.
    Public sign-up must assign CUSTOMER; only Admin may assign SALES_STAFF.
*/
