package com.pharmacare.repository;

import com.pharmacare.entity.WarehouseMedicineThreshold;
import com.pharmacare.entity.WarehouseMedicineThresholdId;
import org.springframework.data.jpa.repository.JpaRepository;

import java.util.List;

public interface WarehouseMedicineThresholdRepository
        extends JpaRepository<WarehouseMedicineThreshold, WarehouseMedicineThresholdId> {
    List<WarehouseMedicineThreshold> findAllByWarehouse_Id(Long warehouseId);
}
