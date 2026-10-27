package com.pharmacare.repository;

import com.pharmacare.entity.Medicine;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;
import java.util.Optional;

public interface MedicineRepository extends JpaRepository<Medicine, Long> {
    Optional<Medicine> findByBarcodeAndActiveTrue(String barcode);

    List<Medicine> findByActiveTrue();

    @Query("SELECT m FROM Medicine m WHERE m.active = true AND " +
           "(LOWER(m.name) LIKE LOWER(CONCAT('%', :query, '%')) OR " +
           "LOWER(m.activeIngredient) LIKE LOWER(CONCAT('%', :query, '%')) OR " +
           "m.barcode LIKE CONCAT('%', :query, '%'))")
    List<Medicine> searchSmart(@Param("query") String query);
}
