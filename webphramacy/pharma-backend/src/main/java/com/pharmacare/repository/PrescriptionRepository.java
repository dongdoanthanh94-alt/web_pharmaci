package com.pharmacare.repository;

import com.pharmacare.entity.Prescription;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface PrescriptionRepository extends JpaRepository<Prescription, Long> {
    List<Prescription> findByCustomerIdOrderByCreatedAtDesc(Long customerId);
    List<Prescription> findByStatusOrderByCreatedAtAsc(Prescription.Status status);
    long countByStatus(Prescription.Status status);
}
