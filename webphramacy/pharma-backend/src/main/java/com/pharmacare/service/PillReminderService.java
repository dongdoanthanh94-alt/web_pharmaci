package com.pharmacare.service;

import com.pharmacare.entity.Medicine;
import com.pharmacare.entity.PillReminder;
import com.pharmacare.entity.User;
import com.pharmacare.repository.MedicineRepository;
import com.pharmacare.repository.PillReminderRepository;
import com.pharmacare.repository.UserRepository;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.time.LocalDate;
import java.time.LocalTime;
import java.util.List;

@Service
public class PillReminderService {
    private final PillReminderRepository pillReminderRepository;
    private final UserRepository userRepository;
    private final MedicineRepository medicineRepository;

    public PillReminderService(
            PillReminderRepository pillReminderRepository,
            UserRepository userRepository,
            MedicineRepository medicineRepository) {
        this.pillReminderRepository = pillReminderRepository;
        this.userRepository = userRepository;
        this.medicineRepository = medicineRepository;
    }

    @Transactional(readOnly = true)
    public List<PillReminder> getActiveReminders(Long userId) {
        return pillReminderRepository.findByUserIdAndEnabledTrueOrderByTimeOfDayAsc(userId);
    }

    @Transactional(readOnly = true)
    public List<PillReminder> getActiveReminders(String phone) {
        return pillReminderRepository.findByUser_PhoneAndEnabledTrueOrderByTimeOfDayAsc(phone);
    }

    @Transactional
    public PillReminder createReminder(Long userId, Long medicineId, String label, String dose, LocalTime time, LocalDate startsOn, LocalDate endsOn) {
        User user = userRepository.findById(userId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy người dùng với ID: " + userId));

        Medicine medicine = null;
        if (medicineId != null) {
            medicine = medicineRepository.findById(medicineId).orElse(null);
        }

        PillReminder reminder = new PillReminder(user, medicine, label, dose, time, startsOn != null ? startsOn : LocalDate.now());
        if (endsOn != null) {
            reminder.setEndsOn(endsOn);
        }
        return pillReminderRepository.save(reminder);
    }

    @Transactional
    public PillReminder toggleEnabled(Long reminderId) {
        PillReminder reminder = pillReminderRepository.findById(reminderId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy lịch nhắc: " + reminderId));
        reminder.setEnabled(!reminder.isEnabled());
        return pillReminderRepository.save(reminder);
    }

    @Transactional
    public PillReminder toggleEnabled(Long reminderId, String phone) {
        PillReminder reminder = pillReminderRepository.findByIdAndUser_Phone(reminderId, phone)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy lịch nhắc: " + reminderId));
        reminder.setEnabled(!reminder.isEnabled());
        return pillReminderRepository.save(reminder);
    }

    @Transactional
    public PillReminder createReminder(String phone, Long medicineId, String label, String dose,
                                       LocalTime time, LocalDate startsOn, LocalDate endsOn) {
        User user = userRepository.findByPhone(phone)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy tài khoản người dùng."));
        Medicine medicine = medicineId == null ? null : medicineRepository.findById(medicineId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy thuốc với ID: " + medicineId));
        PillReminder reminder = new PillReminder(user, medicine, label, dose,
                time, startsOn != null ? startsOn : LocalDate.now());
        if (endsOn != null) {
            reminder.setEndsOn(endsOn);
        }
        return pillReminderRepository.save(reminder);
    }
}
