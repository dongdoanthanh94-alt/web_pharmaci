package com.pharmacare.entity;

import jakarta.persistence.Column;
import jakarta.persistence.EmbeddedId;
import jakarta.persistence.Entity;
import jakarta.persistence.FetchType;
import jakarta.persistence.JoinColumn;
import jakarta.persistence.ManyToOne;
import jakarta.persistence.MapsId;
import jakarta.persistence.Table;

@Entity
@Table(name = "warehouse_medicine_thresholds")
public class WarehouseMedicineThreshold {
    @EmbeddedId
    private WarehouseMedicineThresholdId id;

    @MapsId("warehouseId")
    @ManyToOne(fetch = FetchType.LAZY, optional = false)
    @JoinColumn(name = "warehouse_id")
    private Warehouse warehouse;

    @MapsId("medicineId")
    @ManyToOne(fetch = FetchType.LAZY, optional = false)
    @JoinColumn(name = "medicine_id")
    private Medicine medicine;

    @Column(name = "minimum_quantity", nullable = false)
    private int minimumQuantity;

    protected WarehouseMedicineThreshold() {
    }

    public WarehouseMedicineThreshold(Warehouse warehouse, Medicine medicine, int minimumQuantity) {
        this.warehouse = warehouse;
        this.medicine = medicine;
        this.minimumQuantity = minimumQuantity;
        this.id = new WarehouseMedicineThresholdId(warehouse.getId(), medicine.getId());
    }

    public int getMinimumQuantity() { return minimumQuantity; }
    public void setMinimumQuantity(int minimumQuantity) { this.minimumQuantity = minimumQuantity; }
}
