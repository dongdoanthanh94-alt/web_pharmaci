package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Pattern;

public record AssignWarehouseManagerRequest(
        @NotBlank @Pattern(regexp = "0[35789][0-9]{8}") String phone
) {
}
