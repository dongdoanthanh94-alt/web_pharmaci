package com.pharmacare.controller;

import com.pharmacare.entity.PillReminder;
import com.pharmacare.service.PillReminderService;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.tags.Tag;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.security.access.prepost.PreAuthorize;
import org.springframework.security.core.Authentication;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PatchMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import java.time.LocalDate;
import java.time.LocalTime;
import java.util.List;
import java.util.Map;

@RestController
@RequestMapping("/api/reminders")
@Tag(name = "Pill Reminders", description = "Quản lý lịch nhắc uống thuốc cá nhân theo các buổi (Sáng - Trưa - Tối)")
public class PillReminderController {
    private final PillReminderService pillReminderService;

    public PillReminderController(PillReminderService pillReminderService) {
        this.pillReminderService = pillReminderService;
    }

    @GetMapping
    @Operation(summary = "Lấy danh sách lịch nhắc uống thuốc đang kích hoạt của người dùng")
    @PreAuthorize("hasRole('CUSTOMER')")
    public ResponseEntity<List<PillReminder>> getReminders(Authentication authentication) {
        return ResponseEntity.ok(pillReminderService.getActiveReminders(authentication.getName()));
    }

    @PostMapping
    @Operation(summary = "Tạo mới lịch nhắc uống thuốc")
    @PreAuthorize("hasRole('CUSTOMER')")
    public ResponseEntity<PillReminder> createReminder(@RequestBody Map<String, Object> body,
                                                       Authentication authentication) {
        Long medicineId = body.get("medicineId") != null ? Long.valueOf(String.valueOf(body.get("medicineId"))) : null;
        String label = (String) body.get("label");
        String dose = (String) body.get("dose");
        String timeStr = (String) body.get("timeOfDay"); // "08:00"
        LocalTime time = timeStr != null ? LocalTime.parse(timeStr) : LocalTime.of(8, 0);

        PillReminder reminder = pillReminderService.createReminder(
                authentication.getName(), medicineId, label, dose, time, LocalDate.now(), null);
        return ResponseEntity.status(HttpStatus.CREATED).body(reminder);
    }

    @PatchMapping("/{id}/toggle")
    @Operation(summary = "Bật/Tắt trạng thái kích hoạt của lịch nhắc")
    @PreAuthorize("hasRole('CUSTOMER')")
    public ResponseEntity<PillReminder> toggleReminder(@PathVariable Long id, Authentication authentication) {
        return ResponseEntity.ok(pillReminderService.toggleEnabled(id, authentication.getName()));
    }
}
