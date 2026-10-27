package com.pharmacare.dto.response;

import com.pharmacare.entity.InventoryApprovalRequest;

import java.time.Instant;
import java.time.LocalDate;

public record InventoryApprovalResponse(Long id, Long warehouseId, String type, String status,
                                        Long medicineId, String medicineName, Long batchId,
                                        String batchNumber, LocalDate expiryDate, int quantity,
                                        String requestedBy, String reviewNote, Instant createdAt) {
    public static InventoryApprovalResponse from(InventoryApprovalRequest request) {
        return new InventoryApprovalResponse(request.getId(), request.getWarehouse().getId(),
                request.getRequestType(), request.getStatus(),
                request.getMedicine() == null ? null : request.getMedicine().getId(),
                request.getMedicine() == null ? null : request.getMedicine().getName(),
                request.getBatch() == null ? null : request.getBatch().getId(),
                request.getBatch() == null ? request.getBatchNumber() : request.getBatch().getBatchNumber(),
                request.getBatch() == null ? request.getExpiryDate() : request.getBatch().getExpiryDate(),
                request.getQuantity(), request.getRequester().getFullName(),
                request.getReviewNote(), request.getCreatedAt());
    }
}
