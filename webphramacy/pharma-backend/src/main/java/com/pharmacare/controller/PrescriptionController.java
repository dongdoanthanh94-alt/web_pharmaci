package com.pharmacare.controller;

import com.pharmacare.dto.request.PrescriptionReviewRequest;
import com.pharmacare.dto.response.PrescriptionResponse;
import com.pharmacare.entity.Prescription;
import com.pharmacare.service.PrescriptionService;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.tags.Tag;
import jakarta.validation.Valid;
import org.springframework.http.HttpHeaders;
import org.springframework.http.HttpStatus;
import org.springframework.http.MediaType;
import org.springframework.http.ResponseEntity;
import org.springframework.security.access.prepost.PreAuthorize;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PatchMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RequestPart;
import org.springframework.web.bind.annotation.RestController;
import org.springframework.web.multipart.MultipartFile;

import java.util.List;

@RestController
@RequestMapping("/api/prescriptions")
@Tag(name = "Prescriptions", description = "Quản lý và số hóa đơn thuốc y tế cá nhân với mã hóa AES-256-GCM")
public class PrescriptionController {
    private final PrescriptionService prescriptionService;

    public PrescriptionController(PrescriptionService prescriptionService) {
        this.prescriptionService = prescriptionService;
    }

    @PostMapping(value = "/upload", consumes = MediaType.MULTIPART_FORM_DATA_VALUE)
    @Operation(summary = "Tải lên ảnh hoặc tài liệu đơn thuốc (Multipart Form-Data) - Tự động mã hóa E2EE")
    public ResponseEntity<PrescriptionResponse> uploadPrescription(
            @RequestParam(value = "customerId", defaultValue = "1") Long customerId,
            @RequestPart("file") MultipartFile file,
            @RequestParam(value = "clinicalNote", required = false) String clinicalNote) {

        PrescriptionResponse response = prescriptionService.uploadPrescription(customerId, file, clinicalNote);
        return ResponseEntity.status(HttpStatus.CREATED).body(response);
    }

    @GetMapping("/{id}")
    @Operation(summary = "Xem chi tiết đơn thuốc theo ID")
    public ResponseEntity<PrescriptionResponse> getPrescription(@PathVariable Long id) {
        return ResponseEntity.ok(prescriptionService.getPrescription(id));
    }

    @GetMapping("/{id}/file")
    @Operation(summary = "Tải hoặc xem ảnh đơn thuốc gốc đã được giải mã an toàn")
    public ResponseEntity<byte[]> getDecryptedFile(@PathVariable Long id) {
        byte[] fileBytes = prescriptionService.getDecryptedFileBytes(id);
        return ResponseEntity.ok()
                .header(HttpHeaders.CONTENT_DISPOSITION, "inline; filename=\"prescription_" + id + ".jpg\"")
                .contentType(MediaType.IMAGE_JPEG)
                .body(fileBytes);
    }

    @GetMapping("/pending")
    @PreAuthorize("hasAnyRole('PHARMACIST', 'ADMIN')")
    @Operation(summary = "Lấy danh sách đơn thuốc đang chờ dược sĩ thẩm định")
    public ResponseEntity<List<PrescriptionResponse>> getPendingPrescriptions() {
        return ResponseEntity.ok(prescriptionService.getPendingPrescriptions());
    }

    @PatchMapping("/{id}/review")
    @PreAuthorize("hasAnyRole('PHARMACIST', 'ADMIN')")
    @Operation(summary = "Dược sĩ thẩm định và duyệt/từ chối đơn thuốc điện tử")
    public ResponseEntity<PrescriptionResponse> reviewPrescription(
            @PathVariable Long id,
            @RequestParam(value = "pharmacistId", defaultValue = "2") Long pharmacistId,
            @Valid @RequestBody PrescriptionReviewRequest request) {

        Prescription.Status status = Prescription.Status.valueOf(request.status().toUpperCase());
        PrescriptionResponse response = prescriptionService.reviewPrescription(
                id, pharmacistId, status, request.pharmacistNote());
        return ResponseEntity.ok(response);
    }
}
