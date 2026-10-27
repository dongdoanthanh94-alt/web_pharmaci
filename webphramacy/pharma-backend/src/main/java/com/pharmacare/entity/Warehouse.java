package com.pharmacare.entity;

import jakarta.persistence.Column;
import jakarta.persistence.Entity;
import jakarta.persistence.FetchType;
import jakarta.persistence.GeneratedValue;
import jakarta.persistence.GenerationType;
import jakarta.persistence.Id;
import jakarta.persistence.JoinColumn;
import jakarta.persistence.ManyToOne;
import jakarta.persistence.Table;

@Entity
@Table(name = "warehouses")
public class Warehouse {
    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @Column(nullable = false, length = 150)
    private String name;

    @Column(nullable = false)
    private String address;

    @Column(name = "minimum_expiry_alert_days", nullable = false)
    private int minimumExpiryAlertDays = 90;

    @Column(name = "is_active", nullable = false)
    private boolean active = true;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "manager_user_id", unique = true)
    private User manager;

    protected Warehouse() {
    }

    public Warehouse(String name, String address, int minimumExpiryAlertDays) {
        this.name = name;
        this.address = address;
        this.minimumExpiryAlertDays = minimumExpiryAlertDays;
    }

    public void assignManager(User manager) {
        this.manager = manager;
    }

    public Long getId() { return id; }
    public String getName() { return name; }
    public String getAddress() { return address; }
    public int getMinimumExpiryAlertDays() { return minimumExpiryAlertDays; }
    public boolean isActive() { return active; }
    public User getManager() { return manager; }
}
