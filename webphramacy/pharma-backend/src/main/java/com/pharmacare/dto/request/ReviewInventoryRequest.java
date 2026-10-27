package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Size;

public record ReviewInventoryRequest(
        @NotNull Boolean approve,
        @Size(max = 500) String note
) {
}
