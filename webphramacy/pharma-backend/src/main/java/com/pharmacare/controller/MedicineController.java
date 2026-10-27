package com.pharmacare.controller;

import com.pharmacare.dto.request.BarcodeScanRequest;
import com.pharmacare.dto.response.MedicineResponse;
import com.pharmacare.service.MedicineService;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.tags.Tag;
import jakarta.validation.Valid;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;

import java.util.List;

@RestController
@RequestMapping("/api/medicines")
@Tag(name = "Medicines", description = "Tra cứu danh mục thuốc, tìm kiếm thông minh và quét mã vạch")
public class MedicineController {
    private final MedicineService medicineService;

    public MedicineController(MedicineService medicineService) {
        this.medicineService = medicineService;
    }

    @GetMapping
    @Operation(summary = "Lấy toàn bộ danh mục thuốc đang kinh doanh")
    public List<MedicineResponse> getAllMedicines() {
        return medicineService.findAll();
    }

    @GetMapping("/search")
    @Operation(summary = "Tra cứu thuốc thông minh theo tên, hoạt chất hoặc mã vạch")
    public List<MedicineResponse> searchSmart(@RequestParam(value = "q", required = false) String query) {
        return medicineService.searchSmart(query);
    }

    @GetMapping("/barcode/{barcode}")
    @Operation(summary = "Tìm thuốc chính xác theo mã vạch barcode")
    public MedicineResponse findByBarcode(@PathVariable String barcode) {
        return medicineService.findByBarcode(barcode);
    }

    @PostMapping("/barcode/scan")
    @Operation(summary = "Quét mã vạch từ máy quét POS hoặc camera")
    public MedicineResponse scanBarcode(@Valid @RequestBody BarcodeScanRequest request) {
        return medicineService.findByBarcode(request.barcode());
    }
}
