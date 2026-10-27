package com.pharmacare.dto.response;

import com.pharmacare.entity.Prescription;
import java.time.Instant;

public record PrescriptionResponse(
        Long id,
        Long customerId,
        String customerPhone,
        String customerName,
        String status,
        String reviewNote,
        Long reviewedById,
        String reviewedByName,
        Instant reviewedAt,
        Instant createdAt,
        String downloadUrl
) {
    public static PrescriptionResponse fromEntity(Prescription p, String decryptedNote) {
        return new PrescriptionResponse(
                p.getId(),
                p.getCustomer().getId(),
                p.getCustomer().getPhone(),
                p.getCustomer().getFullName(),
                p.getStatus().name(),
                decryptedNote != null ? decryptedNote : p.getReviewNote(),
                p.getReviewedBy() != null ? p.getReviewedBy().getId() : null,
                p.getReviewedBy() != null ? p.getReviewedBy().getFullName() : null,
                p.getReviewedAt(),
                p.getCreatedAt(),
                "/api/prescriptions/" + p.getId() + "/file"
        );
    }
}
