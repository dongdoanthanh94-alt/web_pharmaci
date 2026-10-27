package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.PositiveOrZero;

public record InventoryThresholdRequest(
        @NotNull Long medicineId,
        @PositiveOrZero int minimumQuantity
) {
}
