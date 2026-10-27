package com.pharmacare.service;

import com.pharmacare.dto.request.InventoryOperationRequest;
import com.pharmacare.dto.request.ReviewInventoryRequest;
import com.pharmacare.dto.response.InventoryApprovalResponse;
import com.pharmacare.dto.response.WarehouseInventoryResponse;
import com.pharmacare.dto.response.WarehouseResponse;
import com.pharmacare.entity.InventoryApprovalRequest;
import com.pharmacare.entity.InventoryTransaction;
import com.pharmacare.entity.WarehouseMedicineThreshold;
import com.pharmacare.repository.BatchRepository;
import com.pharmacare.repository.InventoryApprovalRequestRepository;
import com.pharmacare.repository.InventoryTransactionRepository;
import com.pharmacare.repository.MedicineRepository;
import com.pharmacare.repository.UserRepository;
import com.pharmacare.repository.WarehouseMedicineThresholdRepository;
import com.pharmacare.repository.WarehouseRepository;
import org.springframework.http.HttpStatus;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.server.ResponseStatusException;

import java.time.LocalDate;
import java.time.temporal.ChronoUnit;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

@Service
public class WarehouseService {
    private final WarehouseRepository warehouseRepository;
    private final WarehouseAuthorizationService authorizationService;
    private final BatchRepository batchRepository;
    private final MedicineRepository medicineRepository;
    private final UserRepository userRepository;
    private final InventoryApprovalRequestRepository approvalRepository;
    private final InventoryTransactionRepository transactionRepository;
    private final WarehouseMedicineThresholdRepository thresholdRepository;

    public WarehouseService(WarehouseRepository warehouseRepository,
                            WarehouseAuthorizationService authorizationService,
                            BatchRepository batchRepository,
                            MedicineRepository medicineRepository,
                            UserRepository userRepository,
                            InventoryApprovalRequestRepository approvalRepository,
                            InventoryTransactionRepository transactionRepository,
                            WarehouseMedicineThresholdRepository thresholdRepository) {
        this.warehouseRepository = warehouseRepository;
        this.authorizationService = authorizationService;
        this.batchRepository = batchRepository;
        this.medicineRepository = medicineRepository;
        this.userRepository = userRepository;
        this.approvalRepository = approvalRepository;
        this.transactionRepository = transactionRepository;
        this.thresholdRepository = thresholdRepository;
    }

    @Transactional(readOnly = true)
    public WarehouseResponse myWarehouse(String phone) {
        var warehouse = warehouseRepository.findByManager_PhoneAndActiveTrue(normalizePhone(phone))
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND,
                        "Tài khoản chưa được gán quản lý kho."));
        return WarehouseResponse.from(warehouse);
    }

    @Transactional(readOnly = true)
    public WarehouseInventoryResponse inventory(Long warehouseId, String phone) {
        authorizationService.requireManager(warehouseId, normalizePhone(phone));
        var warehouse = warehouseRepository.findByIdAndActiveTrue(warehouseId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy kho hàng."));
        Map<Long, Integer> minimums = new HashMap<>();
        Map<Long, Integer> totals = new HashMap<>();
        thresholdRepository.findAllByWarehouse_Id(warehouseId)
                .forEach(threshold -> {
                    minimums.put(threshold.getMedicine().getId(), threshold.getMinimumQuantity());
                    totals.put(threshold.getMedicine().getId(), 0);
                });

        List<WarehouseInventoryResponse.InventoryLine> lines = new ArrayList<>();
        List<WarehouseInventoryResponse.InventoryAlert> alerts = new ArrayList<>();
        LocalDate today = LocalDate.now();
        for (var batch : batchRepository.findAllByWarehouseFefo(warehouseId)) {
            Long medicineId = batch.getMedicine().getId();
            if (!batch.getExpiryDate().isBefore(today)) {
                totals.merge(medicineId, batch.getQuantity(), Integer::sum);
            }
            lines.add(new WarehouseInventoryResponse.InventoryLine(
                    medicineId, batch.getMedicine().getName(), batch.getMedicine().getActiveIngredient(),
                    batch.getMedicine().getStrength(), batch.getBatchNumber(), batch.getExpiryDate(),
                    batch.getQuantity(), minimums.getOrDefault(medicineId, 0)));
            long daysToExpiry = ChronoUnit.DAYS.between(today, batch.getExpiryDate());
            if (batch.getQuantity() > 0 && daysToExpiry <= warehouse.getMinimumExpiryAlertDays()) {
                String severity = daysToExpiry < 0 ? "CRITICAL" : "WARNING";
                alerts.add(new WarehouseInventoryResponse.InventoryAlert(severity, "EXPIRY",
                        batch.getMedicine().getName(), batch.getBatchNumber(), batch.getQuantity(),
                        daysToExpiry < 0 ? "Lô thuốc đã hết hạn."
                                : "Lô thuốc sẽ hết hạn sau " + daysToExpiry + " ngày."));
            }
        }
        for (var entry : totals.entrySet()) {
            int minimum = minimums.getOrDefault(entry.getKey(), 0);
            if (minimum > 0 && entry.getValue() < minimum) {
                var medicine = medicineRepository.findById(entry.getKey()).orElseThrow();
                alerts.add(new WarehouseInventoryResponse.InventoryAlert("WARNING", "LOW_STOCK",
                        medicine.getName(), null, entry.getValue(),
                        "Tồn kho thấp hơn ngưỡng tối thiểu " + minimum + "."));
            }
        }
        return new WarehouseInventoryResponse(warehouseId, warehouse.getName(), lines, alerts);
    }

    @Transactional
    public InventoryApprovalResponse createRequest(Long warehouseId, String requesterPhone,
                                                   InventoryOperationRequest request) {
        var warehouse = warehouseRepository.findByIdAndActiveTrue(warehouseId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy kho hàng."));
        var requester = userRepository.findByPhone(normalizePhone(requesterPhone))
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.UNAUTHORIZED, "Không tìm thấy tài khoản."));
        String type = request.type().trim().toUpperCase();
        if (!List.of("RECEIPT", "ISSUE", "DISPOSAL").contains(type)) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST, "Loại phiếu kho không hợp lệ.");
        }
        if ("RECEIPT".equals(type)) {
            if (request.medicineId() == null || request.batchNumber() == null || request.batchNumber().isBlank()
                    || request.expiryDate() == null || !request.expiryDate().isAfter(LocalDate.now())
                    || request.batchId() != null) {
                throw new ResponseStatusException(HttpStatus.BAD_REQUEST,
                        "Phiếu nhập cần thuốc, mã lô, hạn dùng tương lai và không nhận batchId.");
            }
            var medicine = medicineRepository.findById(request.medicineId())
                    .filter(found -> found.isActive())
                    .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy thuốc."));
            return InventoryApprovalResponse.from(approvalRepository.save(new InventoryApprovalRequest(
                    warehouse, type, medicine, null, request.batchNumber().trim(),
                    request.expiryDate(), request.quantity(), requester)));
        }
        if (request.batchId() == null || request.medicineId() != null) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST,
                    "Phiếu xuất/hủy cần batchId và không nhận medicineId.");
        }
        var batch = batchRepository.findByIdForUpdate(request.batchId())
                .filter(found -> found.getWarehouse().getId().equals(warehouseId))
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND,
                        "Không tìm thấy lô thuốc trong kho đã chọn."));
        return InventoryApprovalResponse.from(approvalRepository.save(new InventoryApprovalRequest(
                warehouse, type, null, batch, null, null, request.quantity(), requester)));
    }

    @Transactional(readOnly = true)
    public List<InventoryApprovalResponse> requests(Long warehouseId, String managerPhone) {
        authorizationService.requireManager(warehouseId, normalizePhone(managerPhone));
        return approvalRepository.findAllByWarehouse_IdOrderByCreatedAtDesc(warehouseId)
                .stream().map(InventoryApprovalResponse::from).toList();
    }

    @Transactional
    public InventoryApprovalResponse review(Long warehouseId, Long requestId, String managerPhone,
                                            ReviewInventoryRequest review) {
        String normalizedPhone = normalizePhone(managerPhone);
        authorizationService.requireManager(warehouseId, normalizedPhone);
        var reviewer = userRepository.findByPhone(normalizedPhone)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.UNAUTHORIZED, "Không tìm thấy tài khoản."));
        var approval = approvalRepository.findByIdAndWarehouseForUpdate(requestId, warehouseId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy phiếu kho."));
        if (!"PENDING".equals(approval.getStatus())) {
            throw new ResponseStatusException(HttpStatus.CONFLICT, "Phiếu kho đã được xử lý.");
        }
        if (Boolean.TRUE.equals(review.approve())) {
            applyApprovedOperation(approval, warehouseId);
        }
        approval.review(reviewer, review.approve(), review.note());
        return InventoryApprovalResponse.from(approvalRepository.save(approval));
    }

    @Transactional
    public void setMinimumQuantity(Long warehouseId, Long medicineId, int minimumQuantity, String managerPhone) {
        if (minimumQuantity < 0) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST, "Ngưỡng tồn kho không được âm.");
        }
        authorizationService.requireManager(warehouseId, normalizePhone(managerPhone));
        var warehouse = warehouseRepository.findByIdAndActiveTrue(warehouseId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy kho hàng."));
        var medicine = medicineRepository.findById(medicineId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy thuốc."));
        var threshold = thresholdRepository.findAllByWarehouse_Id(warehouseId).stream()
                .filter(item -> item.getMedicine().getId().equals(medicineId))
                .findFirst().orElseGet(() -> new WarehouseMedicineThreshold(warehouse, medicine, minimumQuantity));
        threshold.setMinimumQuantity(minimumQuantity);
        thresholdRepository.save(threshold);
    }

    private void applyApprovedOperation(InventoryApprovalRequest request, Long warehouseId) {
        LocalDate today = LocalDate.now();
        if ("RECEIPT".equals(request.getRequestType())) {
            if (!request.getExpiryDate().isAfter(today)) {
                throw new ResponseStatusException(HttpStatus.UNPROCESSABLE_ENTITY,
                        "Không thể duyệt nhập lô thuốc đã hết hạn.");
            }
            if (batchRepository.existsByWarehouse_IdAndMedicine_IdAndBatchNumber(
                    warehouseId, request.getMedicine().getId(), request.getBatchNumber())) {
                throw new ResponseStatusException(HttpStatus.CONFLICT, "Mã lô đã tồn tại trong kho.");
            }
            var batch = batchRepository.save(new com.pharmacare.entity.Batch(
                    request.getMedicine(),
                    warehouseRepository.findByIdAndActiveTrue(warehouseId).orElseThrow(),
                    request.getBatchNumber(), request.getExpiryDate(), request.getQuantity()));
            transactionRepository.save(new InventoryTransaction(batch, request.getQuantity(), "RECEIPT"));
            return;
        }

        var batch = batchRepository.findByIdForUpdate(request.getBatch().getId())
                .filter(found -> found.getWarehouse().getId().equals(warehouseId))
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy lô thuốc."));
        if (batch.getQuantity() < request.getQuantity()) {
            throw new ResponseStatusException(HttpStatus.CONFLICT, "Số lượng tồn không đủ để xử lý phiếu.");
        }
        if ("DISPOSAL".equals(request.getRequestType()) && batch.getExpiryDate().isAfter(today)) {
            throw new ResponseStatusException(HttpStatus.UNPROCESSABLE_ENTITY,
                    "Chỉ được duyệt hủy lô thuốc đã hết hạn.");
        }
        if ("ISSUE".equals(request.getRequestType()) && !batch.getExpiryDate().isAfter(today)) {
            throw new ResponseStatusException(HttpStatus.UNPROCESSABLE_ENTITY,
                    "Không thể xuất bán lô thuốc đã hết hạn.");
        }
        batch.decreaseQuantity(request.getQuantity());
        transactionRepository.save(new InventoryTransaction(batch, -request.getQuantity(),
                "DISPOSAL".equals(request.getRequestType()) ? "DISPOSAL" : "ADJUSTMENT"));
    }

    private String normalizePhone(String phone) {
        return phone.replaceAll("[^0-9]", "");
    }
}
