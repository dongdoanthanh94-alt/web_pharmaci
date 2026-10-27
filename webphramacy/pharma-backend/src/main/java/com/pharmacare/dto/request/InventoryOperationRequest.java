package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Positive;

import java.time.LocalDate;

public record InventoryOperationRequest(
        @NotBlank String type,
        Long medicineId,
        Long batchId,
        String batchNumber,
        LocalDate expiryDate,
        @Positive int quantity
) {
}
