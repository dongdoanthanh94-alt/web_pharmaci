package com.pharmacare.repository;

import com.pharmacare.entity.User;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.Optional;
import java.util.List;

@Repository
public interface UserRepository extends JpaRepository<User, Long> {
    Optional<User> findByPhone(String phone);
    Optional<User> findByEmail(String email);
    boolean existsByEmail(String email);
    boolean existsByPhone(String phone);
    boolean existsByEmailAndIdNot(String email, Long id);
    boolean existsByPhoneAndIdNot(String phone, Long id);
    List<User> findDistinctByRoles_CodeAndStatusOrderByFullNameAsc(String roleCode, String status);
    List<User> findDistinctByRoles_CodeAndStatusAndPhoneStartingWithOrderByFullNameAsc(
            String roleCode, String status, String phonePrefix);
}
