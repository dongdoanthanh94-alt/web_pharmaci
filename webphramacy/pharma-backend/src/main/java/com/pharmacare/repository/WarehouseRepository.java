package com.pharmacare.repository;

import com.pharmacare.entity.Warehouse;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.EntityGraph;

import java.util.List;
import java.util.Optional;

public interface WarehouseRepository extends JpaRepository<Warehouse, Long> {
    @EntityGraph(attributePaths = "manager")
    List<Warehouse> findAllByActiveTrueOrderByNameAsc();
    @Override
    @EntityGraph(attributePaths = "manager")
    java.util.List<Warehouse> findAll();
    @EntityGraph(attributePaths = "manager")
    Optional<Warehouse> findByIdAndActiveTrue(Long id);
    @EntityGraph(attributePaths = "manager")
    Optional<Warehouse> findByManager_PhoneAndActiveTrue(String phone);
    boolean existsByManager_Id(Long userId);
}
