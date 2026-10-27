package com.pharmacare.dto.response;

import com.pharmacare.entity.Warehouse;

public record WarehouseResponse(
        Long id,
        String name,
        String address,
        int minimumExpiryAlertDays,
        Long managerId,
        String managerName,
        String managerPhone
) {
    public static WarehouseResponse from(Warehouse warehouse) {
        var manager = warehouse.getManager();
        return new WarehouseResponse(warehouse.getId(), warehouse.getName(), warehouse.getAddress(),
                warehouse.getMinimumExpiryAlertDays(), manager == null ? null : manager.getId(),
                manager == null ? null : manager.getFullName(),
                manager == null ? null : manager.getPhone());
    }
}
