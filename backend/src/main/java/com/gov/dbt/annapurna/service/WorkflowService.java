package com.gov.dbt.annapurna.service;

import com.gov.dbt.annapurna.dto.WorkflowActionDto;
import com.gov.dbt.annapurna.entity.BeneficiaryPersonalDetail;
import com.gov.dbt.annapurna.entity.WorkflowStep;
import com.gov.dbt.annapurna.exception.ResourceNotFoundException;
import com.gov.dbt.annapurna.repository.BeneficiaryRepository;
import com.gov.dbt.annapurna.repository.WorkflowStepRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.PageRequest;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.List;

@Service
public class WorkflowService {

    @Autowired
    private BeneficiaryRepository beneficiaryRepository;

    @Autowired
    private WorkflowStepRepository workflowStepRepository;

    @Transactional
    public BeneficiaryPersonalDetail processWorkflowAction(WorkflowActionDto actionDto, Long userId) {
        BeneficiaryPersonalDetail beneficiary = beneficiaryRepository.findById(actionDto.getApplicationId())
                .orElseThrow(() -> new ResourceNotFoundException("Beneficiary", "applicationId", actionDto.getApplicationId()));

        Integer fromStatus = beneficiary.getNextLevelRoleId();
        Integer toStatus = actionDto.getTargetStatus();

        // Update status in beneficiary entity
        beneficiary.setNextLevelRoleId(toStatus);
        if (toStatus == 30) {
            beneficiary.setIsApproved(1);
            beneficiary.setIsRejected(0);
        } else if (toStatus <= -100) {
            beneficiary.setIsRejected(1);
            beneficiary.setIsApproved(0);
        }

        beneficiaryRepository.save(beneficiary);

        // Record audit trail in workflow_steps table
        WorkflowStep step = WorkflowStep.builder()
                .applicationId(beneficiary.getApplicationId())
                .schemeId(beneficiary.getSchemeId())
                .actionBy(userId)
                .actionType(actionDto.getActionType() != null ? actionDto.getActionType() : "STATUS_CHANGE")
                .fromStatus(fromStatus)
                .toStatus(toStatus)
                .remarks(actionDto.getRemarks())
                .build();

        workflowStepRepository.save(step);

        return beneficiary;
    }

    public Page<BeneficiaryPersonalDetail> getInboxByRoleAndStatus(Integer status, Integer districtCode, Integer blockCode, int page, int size) {
        if (blockCode != null) {
            return beneficiaryRepository.findByStatusAndBlock(status, blockCode, PageRequest.of(page, size));
        } else if (districtCode != null) {
            return beneficiaryRepository.findByStatusAndDistrict(status, districtCode, PageRequest.of(page, size));
        } else {
            return beneficiaryRepository.findByNextLevelRoleId(status, PageRequest.of(page, size));
        }
    }

    public List<WorkflowStep> getAuditHistory(Long applicationId) {
        return workflowStepRepository.findByApplicationIdOrderByCreatedAtDesc(applicationId);
    }
}
