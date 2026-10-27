package com.pharmacare.service;

import com.pharmacare.dto.request.RegisterRequest;
import com.pharmacare.dto.request.StaffCreateRequest;
import com.pharmacare.entity.Role;
import com.pharmacare.entity.User;
import com.pharmacare.repository.RoleRepository;
import com.pharmacare.repository.UserRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.web.server.ResponseStatusException;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.ArgumentMatchers.any;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.never;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

class RegistrationServiceTest {
    private UserRepository userRepository;
    private RoleRepository roleRepository;
    private PasswordEncoder passwordEncoder;
    private RegistrationService registrationService;

    @BeforeEach
    void setUp() {
        userRepository = mock(UserRepository.class);
        roleRepository = mock(RoleRepository.class);
        passwordEncoder = mock(PasswordEncoder.class);
        registrationService = new RegistrationService(userRepository, roleRepository, passwordEncoder);
        when(userRepository.existsByPhone("0912345678")).thenReturn(false);
        when(userRepository.existsByEmail("user@example.com")).thenReturn(false);
        when(passwordEncoder.encode("secret1")).thenReturn("encoded-secret");
    }

    @Test
    void publicRegistrationRejectsStaffRole() {
        RegisterRequest request = new RegisterRequest("Test User", "user@example.com", "0912345678",
                "secret1", "secret1", "SALES_STAFF");

        assertThrows(ResponseStatusException.class, () -> registrationService.register(request));

        verify(userRepository, never()).save(any(User.class));
    }

    @Test
    void publicRegistrationAlwaysCreatesCustomer() {
        when(roleRepository.findByCode("CUSTOMER")).thenReturn(Optional.of(new Role("CUSTOMER", "Khách hàng")));
        RegisterRequest request = new RegisterRequest("Test User", "user@example.com", "0912345678",
                "secret1", "secret1", "customer");

        var response = registrationService.register(request);

        assertEquals("CUSTOMER", response.role());
        assertEquals("ACTIVE", response.status());
        verify(userRepository).save(any(User.class));
    }

    @Test
    void adminStaffCreationAlwaysCreatesSalesStaff() {
        when(roleRepository.findByCode("SALES_STAFF"))
                .thenReturn(Optional.of(new Role("SALES_STAFF", "Nhân viên bán hàng")));
        StaffCreateRequest request = new StaffCreateRequest("Test User", "user@example.com", "0912345678",
                "secret1", "secret1");

        var response = registrationService.createStaff(request);

        assertEquals("SALES_STAFF", response.role());
        assertEquals("ACTIVE", response.status());
        verify(userRepository).save(any(User.class));
    }
}
