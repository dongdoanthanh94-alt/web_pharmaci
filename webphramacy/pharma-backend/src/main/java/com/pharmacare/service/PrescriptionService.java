package com.pharmacare.service;

import com.pharmacare.dto.response.PrescriptionResponse;
import com.pharmacare.entity.Prescription;
import com.pharmacare.entity.User;
import com.pharmacare.repository.PrescriptionRepository;
import com.pharmacare.repository.UserRepository;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.time.Instant;
import java.util.List;
import java.util.Set;
import java.util.UUID;

@Service
public class PrescriptionService {
    private static final Set<String> ALLOWED_CONTENT_TYPES = Set.of(
            "image/jpeg", "image/png", "image/webp", "application/pdf"
    );
    private static final long MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB

    private final PrescriptionRepository prescriptionRepository;
    private final UserRepository userRepository;
    private final CryptoService cryptoService;
    private final Path storageLocation;

    public PrescriptionService(
            PrescriptionRepository prescriptionRepository,
            UserRepository userRepository,
            CryptoService cryptoService,
            @Value("${app.upload.dir:uploads/prescriptions}") String uploadDir) {
        this.prescriptionRepository = prescriptionRepository;
        this.userRepository = userRepository;
        this.cryptoService = cryptoService;
        this.storageLocation = Paths.get(uploadDir).toAbsolutePath().normalize();
        try {
            Files.createDirectories(this.storageLocation);
        } catch (IOException e) {
            throw new RuntimeException("Could not initialize upload storage location", e);
        }
    }

    @Transactional
    public PrescriptionResponse uploadPrescription(Long customerId, MultipartFile file, String clinicalNote) {
        if (file.isEmpty()) {
            throw new IllegalArgumentException("Vui lòng tải lên ảnh hoặc tài liệu đơn thuốc.");
        }
        if (file.getSize() > MAX_FILE_SIZE) {
            throw new IllegalArgumentException("Dung lượng tệp vượt quá giới hạn 10MB cho phép.");
        }
        String contentType = file.getContentType();
        if (contentType == null || !ALLOWED_CONTENT_TYPES.contains(contentType.toLowerCase())) {
            throw new IllegalArgumentException("Định dạng tệp không hợp lệ. Chỉ chấp nhận JPG, PNG, WEBP hoặc PDF.");
        }

        User customer = userRepository.findById(customerId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy thông tin khách hàng với ID: " + customerId));

        try {
            // Read raw bytes and apply AES-256-GCM Envelope Encryption
            byte[] rawBytes = file.getBytes();
            byte[] encryptedBytes = cryptoService.encryptBytes(rawBytes);

            // Store encrypted payload on disk
            String secureFilename = "ENC_" + UUID.randomUUID() + ".dat";
            Path targetPath = this.storageLocation.resolve(secureFilename);
            Files.write(targetPath, encryptedBytes);

            // Encrypt clinical note / diagnosis text for medical privacy
            String encryptedNote = clinicalNote != null && !clinicalNote.isBlank()
                    ? cryptoService.encryptText(clinicalNote)
                    : null;

            Prescription prescription = new Prescription(customer, secureFilename);
            prescription.setReviewNote(encryptedNote);
            prescription = prescriptionRepository.save(prescription);

            return PrescriptionResponse.fromEntity(prescription, clinicalNote);
        } catch (IOException e) {
            throw new RuntimeException("Lỗi lưu trữ tệp đơn thuốc: " + e.getMessage(), e);
        }
    }

    @Transactional(readOnly = true)
    public PrescriptionResponse getPrescription(Long id) {
        Prescription prescription = prescriptionRepository.findById(id)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy đơn thuốc với ID: " + id));

        String decryptedNote = null;
        if (prescription.getReviewNote() != null) {
            try {
                decryptedNote = cryptoService.decryptText(prescription.getReviewNote());
            } catch (Exception ignored) {
                decryptedNote = prescription.getReviewNote();
            }
        }
        return PrescriptionResponse.fromEntity(prescription, decryptedNote);
    }

    @Transactional(readOnly = true)
    public byte[] getDecryptedFileBytes(Long prescriptionId) {
        Prescription prescription = prescriptionRepository.findById(prescriptionId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy đơn thuốc với ID: " + prescriptionId));

        Path filePath = this.storageLocation.resolve(prescription.getFileKey());
        if (!Files.exists(filePath)) {
            throw new IllegalStateException("Tệp đơn thuốc không tồn tại trên hệ thống lưu trữ an toàn.");
        }

        try {
            byte[] encryptedBytes = Files.readAllBytes(filePath);
            return cryptoService.decryptBytes(encryptedBytes);
        } catch (IOException e) {
            throw new RuntimeException("Lỗi đọc tệp mã hóa: " + e.getMessage(), e);
        }
    }

    @Transactional(readOnly = true)
    public List<PrescriptionResponse> getPendingPrescriptions() {
        return prescriptionRepository.findByStatusOrderByCreatedAtAsc(Prescription.Status.PENDING)
                .stream()
                .map(p -> {
                    String decryptedNote = null;
                    if (p.getReviewNote() != null) {
                        try {
                            decryptedNote = cryptoService.decryptText(p.getReviewNote());
                        } catch (Exception ignored) {
                            decryptedNote = p.getReviewNote();
                        }
                    }
                    return PrescriptionResponse.fromEntity(p, decryptedNote);
                })
                .toList();
    }

    @Transactional
    public PrescriptionResponse reviewPrescription(Long prescriptionId, Long pharmacistId, Prescription.Status status, String reviewNote) {
        Prescription prescription = prescriptionRepository.findById(prescriptionId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy đơn thuốc ID: " + prescriptionId));

        User pharmacist = userRepository.findById(pharmacistId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy Dược sĩ với ID: " + pharmacistId));

        prescription.setStatus(status);
        prescription.setReviewedBy(pharmacist);
        prescription.setReviewedAt(Instant.now());
        prescription.setReviewNote(reviewNote != null ? reviewNote : "Dược sĩ " + pharmacist.getFullName() + " đã thẩm định.");

        Prescription updated = prescriptionRepository.save(prescription);
        return PrescriptionResponse.fromEntity(updated, updated.getReviewNote());
    }
}
