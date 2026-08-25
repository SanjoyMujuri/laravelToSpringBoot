package com.gov.dbt.annapurna.controller;

import com.gov.dbt.annapurna.dto.ApiResponse;
import com.gov.dbt.annapurna.dto.WorkflowActionDto;
import com.gov.dbt.annapurna.entity.BeneficiaryPersonalDetail;
import com.gov.dbt.annapurna.entity.WorkflowStep;
import com.gov.dbt.annapurna.security.UserPrincipal;
import com.gov.dbt.annapurna.service.WorkflowService;
import jakarta.validation.Valid;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.http.ResponseEntity;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.*;

import java.util.List;

@RestController
@RequestMapping("/api/v1/workflow")
@CrossOrigin
public class WorkflowController {

    @Autowired
    private WorkflowService workflowService;

    @PostMapping("/action")
    public ResponseEntity<ApiResponse<BeneficiaryPersonalDetail>> executeAction(
            @Valid @RequestBody WorkflowActionDto actionDto,
            @AuthenticationPrincipal UserPrincipal userPrincipal) {

        Long userId = (userPrincipal != null) ? userPrincipal.getId() : 1L;
        BeneficiaryPersonalDetail result = workflowService.processWorkflowAction(actionDto, userId);
        return ResponseEntity.ok(ApiResponse.success(result, "Workflow action executed successfully"));
    }

    @GetMapping("/inbox")
    public ResponseEntity<ApiResponse<Page<BeneficiaryPersonalDetail>>> getInbox(
            @RequestParam Integer status,
            @RequestParam(required = false) Integer districtCode,
            @RequestParam(required = false) Integer blockCode,
            @RequestParam(defaultValue = "0") int page,
            @RequestParam(defaultValue = "10") int size) {

        Page<BeneficiaryPersonalDetail> inbox = workflowService.getInboxByRoleAndStatus(status, districtCode, blockCode, page, size);
        return ResponseEntity.ok(ApiResponse.success(inbox, "Inbox fetched successfully"));
    }

    @GetMapping("/history/{applicationId}")
    public ResponseEntity<ApiResponse<List<WorkflowStep>>> getHistory(@PathVariable Long applicationId) {
        List<WorkflowStep> history = workflowService.getAuditHistory(applicationId);
        return ResponseEntity.ok(ApiResponse.success(history, "Audit history fetched successfully"));
    }
}
