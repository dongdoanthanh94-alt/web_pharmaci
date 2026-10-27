package com.pharmacare.repository;

import com.pharmacare.entity.PillReminder;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface PillReminderRepository extends JpaRepository<PillReminder, Long> {
    List<PillReminder> findByUserIdAndEnabledTrueOrderByTimeOfDayAsc(Long userId);
    List<PillReminder> findByUserIdOrderByTimeOfDayAsc(Long userId);
    List<PillReminder> findByUser_PhoneAndEnabledTrueOrderByTimeOfDayAsc(String phone);
    java.util.Optional<PillReminder> findByIdAndUser_Phone(Long id, String phone);
}
