package com.pharmacare.service;

import com.pharmacare.dto.response.MedicineResponse;
import com.pharmacare.repository.MedicineRepository;
import org.springframework.http.HttpStatus;
import org.springframework.stereotype.Service;
import org.springframework.web.server.ResponseStatusException;

import java.util.List;

@Service
public class MedicineService {
    private final MedicineRepository medicineRepository;

    public MedicineService(MedicineRepository medicineRepository) {
        this.medicineRepository = medicineRepository;
    }

    public List<MedicineResponse> findAll() {
        return medicineRepository.findByActiveTrue().stream()
                .map(MedicineResponse::from)
                .toList();
    }

    public List<MedicineResponse> searchSmart(String query) {
        if (query == null || query.isBlank()) {
            return findAll();
        }
        return medicineRepository.searchSmart(query.trim()).stream()
                .map(MedicineResponse::from)
                .toList();
    }

    public MedicineResponse findByBarcode(String barcode) {
        return medicineRepository.findByBarcodeAndActiveTrue(barcode)
                .map(MedicineResponse::from)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy thuốc theo mã vạch."));
    }
}
