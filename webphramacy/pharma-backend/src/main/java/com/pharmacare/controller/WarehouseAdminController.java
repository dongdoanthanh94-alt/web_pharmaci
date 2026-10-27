package com.pharmacare.controller;

import com.pharmacare.dto.request.AssignWarehouseManagerRequest;
import com.pharmacare.dto.request.WarehouseRequest;
import com.pharmacare.dto.response.WarehouseResponse;
import com.pharmacare.entity.Warehouse;
import com.pharmacare.repository.UserRepository;
import com.pharmacare.repository.WarehouseRepository;
import jakarta.validation.Valid;
import org.springframework.http.HttpStatus;
import org.springframework.security.access.prepost.PreAuthorize;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.PutMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.ResponseStatus;
import org.springframework.web.bind.annotation.RestController;
import org.springframework.web.server.ResponseStatusException;

import java.util.List;

@RestController
@RequestMapping("/api/admin")
@PreAuthorize("hasRole('ADMIN')")
public class WarehouseAdminController {
    private final WarehouseRepository warehouseRepository;
    private final UserRepository userRepository;

    public WarehouseAdminController(WarehouseRepository warehouseRepository, UserRepository userRepository) {
        this.warehouseRepository = warehouseRepository;
        this.userRepository = userRepository;
    }

    @GetMapping("/warehouses")
    public List<WarehouseResponse> listWarehouses() {
        return warehouseRepository.findAllByActiveTrueOrderByNameAsc().stream()
                .map(WarehouseResponse::from).toList();
    }

    @PostMapping("/warehouses")
    @ResponseStatus(HttpStatus.CREATED)
    public WarehouseResponse createWarehouse(@Valid @RequestBody WarehouseRequest request) {
        return WarehouseResponse.from(warehouseRepository.save(new Warehouse(
                request.name().trim(), request.address().trim(), request.minimumExpiryAlertDays())));
    }

    @GetMapping("/pharmacists")
    public List<PharmacistOption> searchPharmacists(@RequestParam(defaultValue = "") String phone) {
        String prefix = phone.replaceAll("[^0-9]", "");
        if (prefix.length() > 10) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST, "Số điện thoại không hợp lệ.");
        }
        return userRepository.findDistinctByRoles_CodeAndStatusAndPhoneStartingWithOrderByFullNameAsc(
                        "PHARMACIST", "ACTIVE", prefix).stream()
                .map(user -> new PharmacistOption(user.getId(), user.getFullName(), user.getPhone()))
                .toList();
    }

    @PutMapping("/warehouses/{warehouseId}/manager")
    public WarehouseResponse assignManager(@PathVariable Long warehouseId,
                                           @Valid @RequestBody AssignWarehouseManagerRequest request) {
        var warehouse = warehouseRepository.findByIdAndActiveTrue(warehouseId)
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND, "Không tìm thấy kho hàng."));
        var pharmacist = userRepository.findByPhone(request.phone())
                .orElseThrow(() -> new ResponseStatusException(HttpStatus.NOT_FOUND,
                        "Số điện thoại chưa có tài khoản trên hệ thống. Vui lòng yêu cầu Dược sĩ đăng ký trước."));
        if (pharmacist.getRoles().stream().noneMatch(role -> "PHARMACIST".equals(role.getCode()))) {
            throw new ResponseStatusException(HttpStatus.UNPROCESSABLE_ENTITY,
                    "Số điện thoại này không thuộc tài khoản Dược sĩ.");
        }
        if (!"ACTIVE".equals(pharmacist.getStatus())) {
            throw new ResponseStatusException(HttpStatus.CONFLICT,
                    "Tài khoản Dược sĩ chưa được Admin duyệt hoặc đang bị khóa.");
        }
        warehouseRepository.findAllByActiveTrueOrderByNameAsc().stream()
                .filter(other -> other.getManager() != null
                        && other.getManager().getId().equals(pharmacist.getId())
                        && !other.getId().equals(warehouseId))
                .findFirst()
                .ifPresent(other -> {
                    throw new ResponseStatusException(HttpStatus.CONFLICT,
                            "Dược sĩ này đang được phân công quản lý kho " + other.getName() + ".");
                });
        warehouse.assignManager(pharmacist);
        return WarehouseResponse.from(warehouseRepository.save(warehouse));
    }

    public record PharmacistOption(Long id, String fullName, String phone) {
    }
}
