package com.pharmacare.controller;

import com.pharmacare.dto.request.InventoryOperationRequest;
import com.pharmacare.dto.request.ReviewInventoryRequest;
import com.pharmacare.dto.request.InventoryThresholdRequest;
import com.pharmacare.dto.response.InventoryApprovalResponse;
import com.pharmacare.dto.response.WarehouseInventoryResponse;
import com.pharmacare.dto.response.WarehouseResponse;
import com.pharmacare.service.WarehouseService;
import jakarta.validation.Valid;
import org.springframework.http.HttpStatus;
import org.springframework.security.access.prepost.PreAuthorize;
import org.springframework.security.core.Authentication;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.PutMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.ResponseStatus;
import org.springframework.web.bind.annotation.RestController;

import java.util.List;

@RestController
@RequestMapping("/api/warehouses")
public class WarehouseController {
    private final WarehouseService warehouseService;

    public WarehouseController(WarehouseService warehouseService) {
        this.warehouseService = warehouseService;
    }

    @GetMapping("/mine")
    @PreAuthorize("hasRole('PHARMACIST')")
    public WarehouseResponse myWarehouse(Authentication authentication) {
        return warehouseService.myWarehouse(authentication.getName());
    }

    @GetMapping("/{warehouseId}/inventory")
    @PreAuthorize("hasRole('PHARMACIST')")
    public WarehouseInventoryResponse inventory(@PathVariable Long warehouseId, Authentication authentication) {
        return warehouseService.inventory(warehouseId, authentication.getName());
    }

    @PutMapping("/{warehouseId}/thresholds")
    @PreAuthorize("hasRole('PHARMACIST')")
    @ResponseStatus(HttpStatus.NO_CONTENT)
    public void setThreshold(@PathVariable Long warehouseId,
                             @Valid @RequestBody InventoryThresholdRequest request,
                             Authentication authentication) {
        warehouseService.setMinimumQuantity(warehouseId, request.medicineId(), request.minimumQuantity(),
                authentication.getName());
    }

    @PostMapping("/{warehouseId}/inventory-requests")
    @PreAuthorize("hasAnyRole('SALES_STAFF', 'PHARMACIST', 'WAREHOUSE')")
    @ResponseStatus(HttpStatus.CREATED)
    public InventoryApprovalResponse createInventoryRequest(@PathVariable Long warehouseId,
                                                             @Valid @RequestBody InventoryOperationRequest request,
                                                             Authentication authentication) {
        return warehouseService.createRequest(warehouseId, authentication.getName(), request);
    }

    @GetMapping("/{warehouseId}/inventory-requests")
    @PreAuthorize("hasRole('PHARMACIST')")
    public List<InventoryApprovalResponse> requests(@PathVariable Long warehouseId,
                                                     Authentication authentication) {
        return warehouseService.requests(warehouseId, authentication.getName());
    }

    @PutMapping("/{warehouseId}/inventory-requests/{requestId}")
    @PreAuthorize("hasRole('PHARMACIST')")
    public InventoryApprovalResponse review(@PathVariable Long warehouseId, @PathVariable Long requestId,
                                             @Valid @RequestBody ReviewInventoryRequest request,
                                             Authentication authentication) {
        return warehouseService.review(warehouseId, requestId, authentication.getName(), request);
    }
}
