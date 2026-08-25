package com.gov.dbt.annapurna.controller;

import com.gov.dbt.annapurna.dto.ApiResponse;
import com.gov.dbt.annapurna.dto.BeneficiaryRegistrationDto;
import com.gov.dbt.annapurna.entity.BeneficiaryPersonalDetail;
import com.gov.dbt.annapurna.security.UserPrincipal;
import com.gov.dbt.annapurna.service.BeneficiaryService;
import jakarta.validation.Valid;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.http.ResponseEntity;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/v1/beneficiary")
@CrossOrigin
public class BeneficiaryController {

    @Autowired
    private BeneficiaryService beneficiaryService;

    @PostMapping("/save")
    public ResponseEntity<ApiResponse<BeneficiaryPersonalDetail>> saveBeneficiary(
            @Valid @RequestBody BeneficiaryRegistrationDto dto,
            @AuthenticationPrincipal UserPrincipal userPrincipal) {

        Long userId = (userPrincipal != null) ? userPrincipal.getId() : 1L;
        BeneficiaryPersonalDetail result = beneficiaryService.saveOrUpdateBeneficiary(dto, userId);
        return ResponseEntity.ok(ApiResponse.success(result, "Beneficiary saved successfully"));
    }

    @GetMapping("/{applicationId}")
    public ResponseEntity<ApiResponse<BeneficiaryPersonalDetail>> getBeneficiaryDetails(@PathVariable Long applicationId) {
        BeneficiaryPersonalDetail result = beneficiaryService.getById(applicationId);
        return ResponseEntity.ok(ApiResponse.success(result, "Beneficiary details fetched successfully"));
    }

    @GetMapping("/list/status/{status}")
    public ResponseEntity<ApiResponse<Page<BeneficiaryPersonalDetail>>> getByStatus(
            @PathVariable Integer status,
            @RequestParam(defaultValue = "0") int page,
            @RequestParam(defaultValue = "10") int size) {
        Page<BeneficiaryPersonalDetail> result = beneficiaryService.getByStatus(status, page, size);
        return ResponseEntity.ok(ApiResponse.success(result, "Beneficiaries list fetched successfully"));
    }
}
