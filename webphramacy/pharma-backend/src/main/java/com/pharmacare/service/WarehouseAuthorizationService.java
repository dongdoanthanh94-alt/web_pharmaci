package com.pharmacare.service;

import com.pharmacare.repository.WarehouseRepository;
import org.springframework.http.HttpStatus;
import org.springframework.stereotype.Service;
import org.springframework.web.server.ResponseStatusException;

@Service
public class WarehouseAuthorizationService {
    private final WarehouseRepository warehouseRepository;

    public WarehouseAuthorizationService(WarehouseRepository warehouseRepository) {
        this.warehouseRepository = warehouseRepository;
    }

    public void requireManager(Long warehouseId, String phone) {
        var warehouse = warehouseRepository.findByIdAndActiveTrue(warehouseId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy kho hàng."));
        if (warehouse.getManager() == null || !warehouse.getManager().getPhone().equals(phone)) {
            throw new ResponseStatusException(HttpStatus.FORBIDDEN,
                    "Bạn không được phân công quản lý kho hàng này.");
        }
    }
}
