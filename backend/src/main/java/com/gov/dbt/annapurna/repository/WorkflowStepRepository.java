package com.gov.dbt.annapurna.repository;

import com.gov.dbt.annapurna.entity.WorkflowStep;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface WorkflowStepRepository extends JpaRepository<WorkflowStep, Long> {

    List<WorkflowStep> findByApplicationIdOrderByCreatedAtDesc(Long applicationId);
}
