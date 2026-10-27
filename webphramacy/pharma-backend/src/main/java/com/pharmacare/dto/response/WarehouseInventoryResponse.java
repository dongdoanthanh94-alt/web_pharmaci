package com.pharmacare.dto.response;

import java.time.LocalDate;
import java.util.List;

public record WarehouseInventoryResponse(
        Long warehouseId,
        String warehouseName,
        List<InventoryLine> inventory,
        List<InventoryAlert> alerts
) {
    public record InventoryLine(Long medicineId, String medicineName, String activeIngredient,
                                String strength, String batchNumber, LocalDate expiryDate,
                                int quantity, int minimumQuantity) {
    }

    public record InventoryAlert(String severity, String type, String medicineName,
                                 String batchNumber, int quantity, String message) {
    }
}
