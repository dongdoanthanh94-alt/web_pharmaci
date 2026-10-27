/*
    PharmaCare SQL Server - medicines and inventory
    Run PharmacyCare_Accounts.sql first, then run this file in SSMS.
    Adds the product catalog, stock batches and inventory transaction history.
*/
SET NOCOUNT ON;
SET XACT_ABORT ON;
GO

IF DB_ID(N'PharmacyCare') IS NULL
    THROW 50001, 'Database PharmacyCare does not exist. Run PharmacyCare_Accounts.sql first.', 1;
GO

USE [PharmacyCare];
GO

BEGIN TRY
    BEGIN TRANSACTION;

    IF OBJECT_ID(N'dbo.medicines', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.medicines (
            id BIGINT IDENTITY(1,1) NOT NULL
                CONSTRAINT PK_medicines PRIMARY KEY,
            name NVARCHAR(200) NOT NULL,
            active_ingredient NVARCHAR(200) NOT NULL,
            strength NVARCHAR(100) NOT NULL,
            dosage_form NVARCHAR(100) NULL,
            unit NVARCHAR(40) NOT NULL,
            sale_price DECIMAL(12,2) NOT NULL,
            barcode VARCHAR(100) NOT NULL
                CONSTRAINT UQ_medicines_barcode UNIQUE,
            requires_prescription BIT NOT NULL
                CONSTRAINT DF_medicines_requires_prescription DEFAULT (0),
            is_active BIT NOT NULL
                CONSTRAINT DF_medicines_is_active DEFAULT (1),
            created_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_medicines_created_at DEFAULT (SYSUTCDATETIME()),
            updated_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_medicines_updated_at DEFAULT (SYSUTCDATETIME()),
            CONSTRAINT CK_medicines_sale_price CHECK (sale_price >= 0)
        );
    END;

    IF OBJECT_ID(N'dbo.batches', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.batches (
            id BIGINT IDENTITY(1,1) NOT NULL
                CONSTRAINT PK_batches PRIMARY KEY,
            medicine_id BIGINT NOT NULL,
            batch_number NVARCHAR(100) NOT NULL,
            expiry_date DATE NOT NULL,
            quantity INT NOT NULL
                CONSTRAINT DF_batches_quantity DEFAULT (0),
            created_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_batches_created_at DEFAULT (SYSUTCDATETIME()),
            CONSTRAINT FK_batches_medicines FOREIGN KEY (medicine_id)
                REFERENCES dbo.medicines(id),
            CONSTRAINT UQ_batches_medicine_batch UNIQUE (medicine_id, batch_number),
            CONSTRAINT CK_batches_quantity CHECK (quantity >= 0)
        );
    END;

    IF OBJECT_ID(N'dbo.inventory_transactions', N'U') IS NULL
    BEGIN
        CREATE TABLE dbo.inventory_transactions (
            id BIGINT IDENTITY(1,1) NOT NULL
                CONSTRAINT PK_inventory_transactions PRIMARY KEY,
            batch_id BIGINT NOT NULL,
            changed_by BIGINT NULL,
            quantity_delta INT NOT NULL,
            transaction_type VARCHAR(20) NOT NULL,
            note NVARCHAR(500) NULL,
            created_at DATETIME2(0) NOT NULL
                CONSTRAINT DF_inventory_transactions_created_at DEFAULT (SYSUTCDATETIME()),
            CONSTRAINT FK_inventory_transactions_batches FOREIGN KEY (batch_id)
                REFERENCES dbo.batches(id),
            CONSTRAINT FK_inventory_transactions_users FOREIGN KEY (changed_by)
                REFERENCES dbo.users(id),
            CONSTRAINT CK_inventory_transactions_quantity CHECK (quantity_delta <> 0),
            CONSTRAINT CK_inventory_transactions_type
                CHECK (transaction_type IN ('RECEIPT', 'SALE', 'RETURN', 'ADJUSTMENT'))
        );
    END;

    INSERT INTO dbo.medicines
        (name, active_ingredient, strength, dosage_form, unit, sale_price, barcode, requires_prescription)
    SELECT source.name, source.active_ingredient, source.strength, source.dosage_form,
           source.unit, source.sale_price, source.barcode, source.requires_prescription
    FROM (VALUES
        (N'Paracetamol 500mg', N'Paracetamol', N'500mg', N'Viên nén', N'viên', 2500.00, '8935001234501', 0),
        (N'Vitamin C 1000mg', N'Ascorbic acid', N'1000mg', N'Viên sủi', N'hộp', 45000.00, '8935001234502', 0),
        (N'Omeprazole 20mg', N'Omeprazole', N'20mg', N'Viên nang', N'viên', 3200.00, '8935001234503', 0),
        (N'Nước muối sinh lý 0.9%', N'Sodium chloride', N'0.9%', N'Dung dịch', N'chai', 12000.00, '8935001234504', 0),
        (N'Amoxicillin 500mg', N'Amoxicillin', N'500mg', N'Viên nang', N'viên', 1800.00, '8935001234505', 1),
        (N'Oresol', N'Electrolytes', N'27.9g', N'Bột pha uống', N'gói', 5000.00, '8935001234506', 0),
        (N'Ibuprofen 200mg', N'Ibuprofen', N'200mg', N'Viên nén bao phim', N'viên', 1500.00, '8935001234507', 0),
        (N'Cetirizine 10mg', N'Cetirizine', N'10mg', N'Viên nén', N'viên', 1200.00, '8935001234508', 0),
        (N'Loratadine 10mg', N'Loratadine', N'10mg', N'Viên nén', N'viên', 1800.00, '8935001234509', 0),
        (N'Metformin 500mg', N'Metformin hydrochloride', N'500mg', N'Viên nén', N'viên', 900.00, '8935001234510', 1),
        (N'Amlodipine 5mg', N'Amlodipine', N'5mg', N'Viên nén', N'viên', 700.00, '8935001234511', 1),
        (N'Losartan 50mg', N'Losartan potassium', N'50mg', N'Viên nén bao phim', N'viên', 1100.00, '8935001234512', 1),
        (N'Atorvastatin 10mg', N'Atorvastatin', N'10mg', N'Viên nén bao phim', N'viên', 1300.00, '8935001234513', 1),
        (N'Gaviscon hỗn dịch uống', N'Sodium alginate, sodium bicarbonate', N'10ml', N'Hỗn dịch uống', N'gói', 6500.00, '8935001234514', 0),
        (N'Loperamide 2mg', N'Loperamide hydrochloride', N'2mg', N'Viên nang', N'viên', 1600.00, '8935001234515', 0),
        (N'Clotrimazole 1%', N'Clotrimazole', N'1%', N'Kem bôi ngoài da', N'tuýp', 22000.00, '8935001234516', 0),
        (N'Dextromethorphan 15mg/5ml', N'Dextromethorphan', N'15mg/5ml', N'Siro uống', N'chai', 28000.00, '8935001234517', 0),
        (N'Kẽm gluconat 10mg', N'Zinc gluconate', N'10mg', N'Viên nén', N'viên', 1000.00, '8935001234518', 0),
        (N'Sắt fumarat 200mg', N'Ferrous fumarate', N'200mg', N'Viên nén', N'viên', 1500.00, '8935001234519', 0),
        (N'Diclofenac gel 1%', N'Diclofenac diethylamine', N'1%', N'Gel bôi ngoài da', N'tuýp', 32000.00, '8935001234520', 0)
    ) AS source(name, active_ingredient, strength, dosage_form, unit, sale_price, barcode, requires_prescription)
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.medicines existing WHERE existing.barcode = source.barcode
    );

    INSERT INTO dbo.batches (medicine_id, batch_number, expiry_date, quantity)
    SELECT medicine.id, source.batch_number, source.expiry_date, source.quantity
    FROM (VALUES
        ('8935001234501', N'DEMO-PAR-001', CONVERT(date, '2027-06-30'), 84),
        ('8935001234502', N'DEMO-VIT-001', CONVERT(date, '2027-07-19'), 8),
        ('8935001234503', N'DEMO-OME-001', CONVERT(date, '2027-08-28'), 156),
        ('8935001234504', N'DEMO-NSO-001', CONVERT(date, '2027-12-12'), 320),
        ('8935001234505', N'DEMO-AMX-001', CONVERT(date, '2027-03-02'), 240),
        ('8935001234506', N'DEMO-ORS-001', CONVERT(date, '2028-06-01'), 92)
    ) AS source(barcode, batch_number, expiry_date, quantity)
    INNER JOIN dbo.medicines AS medicine ON medicine.barcode = source.barcode
    WHERE NOT EXISTS (
        SELECT 1
        FROM dbo.batches existing
        WHERE existing.medicine_id = medicine.id
          AND existing.batch_number = source.batch_number
    );

    INSERT INTO dbo.inventory_transactions
        (batch_id, quantity_delta, transaction_type, note)
    SELECT batch.id, batch.quantity, 'RECEIPT', N'Dữ liệu tồn kho demo'
    FROM dbo.batches AS batch
    WHERE batch.batch_number IN (
        N'DEMO-PAR-001', N'DEMO-VIT-001', N'DEMO-OME-001',
        N'DEMO-NSO-001', N'DEMO-AMX-001', N'DEMO-ORS-001'
    )
      AND NOT EXISTS (
          SELECT 1
          FROM dbo.inventory_transactions existing
          WHERE existing.batch_id = batch.id
            AND existing.note = N'Dữ liệu tồn kho demo'
      );

    COMMIT TRANSACTION;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
GO

SELECT
    (SELECT COUNT(*) FROM dbo.medicines) AS medicine_count,
    (SELECT COUNT(*) FROM dbo.batches) AS batch_count,
    (SELECT COUNT(*) FROM dbo.inventory_transactions) AS inventory_transaction_count;
GO
