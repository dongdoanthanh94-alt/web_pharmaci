package com.pharmacare.controller;

import com.pharmacare.service.PaymentService;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.tags.Tag;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;

import java.math.BigDecimal;
import java.util.Map;

@RestController
@RequestMapping("/api/payments")
@Tag(name = "Payments", description = "Tích hợp cổng thanh toán đa kênh: VNPay, MoMo và Chuyển khoản VietQR")
public class PaymentController {
    private final PaymentService paymentService;

    public PaymentController(PaymentService paymentService) {
        this.paymentService = paymentService;
    }

    @PostMapping("/vnpay/create-url")
    @Operation(summary = "Tạo liên kết thanh toán VNPay có chữ ký số HMAC-SHA512")
    public ResponseEntity<Map<String, String>> createVnPayUrl(@RequestBody Map<String, Object> body) {
        String orderId = String.valueOf(body.get("orderId"));
        BigDecimal amount = new BigDecimal(String.valueOf(body.get("amount")));
        String orderInfo = (String) body.get("orderInfo");

        String paymentUrl = paymentService.createVnPayPaymentUrl(orderId, amount, orderInfo);
        return ResponseEntity.ok(Map.of(
                "orderId", orderId,
                "paymentUrl", paymentUrl
        ));
    }

    @PostMapping("/vietqr/generate")
    @Operation(summary = "Tạo mã QR Napas 24/7 chuyển khoản ngân hàng trực tiếp")
    public ResponseEntity<Map<String, String>> generateVietQr(@RequestBody Map<String, Object> body) {
        String bankCode = (String) body.getOrDefault("bankCode", "MB");
        String accountNumber = (String) body.getOrDefault("accountNumber", "0888999888");
        BigDecimal amount = new BigDecimal(String.valueOf(body.get("amount")));
        String orderCode = String.valueOf(body.get("orderCode"));

        String qrUrl = paymentService.createVietQrUrl(bankCode, accountNumber, amount, orderCode);
        return ResponseEntity.ok(Map.of(
                "orderCode", orderCode,
                "qrUrl", qrUrl,
                "accountName", "TIEM THUOC THANH DONG",
                "bank", bankCode
        ));
    }

    @GetMapping("/vnpay-return")
    @Operation(summary = "Xử lý phản hồi thanh toán từ VNPay")
    public ResponseEntity<Map<String, String>> vnPayReturn(@RequestParam Map<String, String> allParams) {
        String responseCode = allParams.get("vnp_ResponseCode");
        String txnRef = allParams.get("vnp_TxnRef");
        boolean isSuccess = "00".equals(responseCode);

        return ResponseEntity.ok(Map.of(
                "orderId", txnRef != null ? txnRef : "",
                "status", isSuccess ? "SUCCESS" : "FAILED",
                "message", isSuccess ? "Thanh toán thành công qua VNPay" : "Giao dịch không thành công hoặc bị hủy"
        ));
    }
}
