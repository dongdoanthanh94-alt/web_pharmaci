package com.pharmacare.repository;

import com.pharmacare.entity.InventoryApprovalRequest;
import jakarta.persistence.LockModeType;
import org.springframework.data.jpa.repository.EntityGraph;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Lock;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;
import java.util.Optional;

public interface InventoryApprovalRequestRepository extends JpaRepository<InventoryApprovalRequest, Long> {
    @EntityGraph(attributePaths = {"warehouse", "medicine", "batch", "requester"})
    List<InventoryApprovalRequest> findAllByWarehouse_IdOrderByCreatedAtDesc(Long warehouseId);

    @Lock(LockModeType.PESSIMISTIC_WRITE)
    @EntityGraph(attributePaths = {"warehouse", "medicine", "batch"})
    @Query("select r from InventoryApprovalRequest r where r.id = :id and r.warehouse.id = :warehouseId")
    Optional<InventoryApprovalRequest> findByIdAndWarehouseForUpdate(
            @Param("id") Long id, @Param("warehouseId") Long warehouseId);
}
