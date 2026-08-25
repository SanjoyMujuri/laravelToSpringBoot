package com.gov.dbt.annapurna.dto;

import jakarta.validation.constraints.NotNull;
import lombok.Data;

@Data
public class WorkflowActionDto {

    @NotNull(message = "Application ID is required")
    private Long applicationId;

    @NotNull(message = "Target action/status code is required")
    private Integer targetStatus; // e.g. 10 (Submit), 11 (Recommend Enquiry), 18 (Verify Accept), 30 (Approve), -100 (Reject)

    private String actionType; // SUBMIT, RECOMMEND, VERIFY, APPROVE, REVERT, REJECT

    private String remarks;
}
