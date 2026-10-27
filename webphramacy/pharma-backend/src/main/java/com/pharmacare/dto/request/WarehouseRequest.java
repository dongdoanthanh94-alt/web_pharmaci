package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Positive;
import jakarta.validation.constraints.Size;

public record WarehouseRequest(
        @NotBlank @Size(max = 150) String name,
        @NotBlank String address,
        @Positive int minimumExpiryAlertDays
) {
}
