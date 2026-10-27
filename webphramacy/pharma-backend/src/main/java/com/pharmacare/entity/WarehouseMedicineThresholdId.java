package com.pharmacare.entity;

import jakarta.persistence.Column;
import jakarta.persistence.Embeddable;

import java.io.Serializable;
import java.util.Objects;

@Embeddable
public class WarehouseMedicineThresholdId implements Serializable {
    @Column(name = "warehouse_id")
    private Long warehouseId;

    @Column(name = "medicine_id")
    private Long medicineId;

    protected WarehouseMedicineThresholdId() {
    }

    public WarehouseMedicineThresholdId(Long warehouseId, Long medicineId) {
        this.warehouseId = warehouseId;
        this.medicineId = medicineId;
    }

    @Override
    public boolean equals(Object other) {
        if (this == other) return true;
        if (!(other instanceof WarehouseMedicineThresholdId that)) return false;
        return Objects.equals(warehouseId, that.warehouseId)
                && Objects.equals(medicineId, that.medicineId);
    }

    @Override
    public int hashCode() {
        return Objects.hash(warehouseId, medicineId);
    }
}
