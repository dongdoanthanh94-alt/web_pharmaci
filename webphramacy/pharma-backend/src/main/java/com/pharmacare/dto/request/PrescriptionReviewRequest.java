package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotNull;

public record PrescriptionReviewRequest(
        @NotNull(message = "Trạng thái thẩm định không được để trống")
        String status, // APPROVED hoặc REJECTED

        String pharmacistNote
) {}
