package com.gov.dbt.annapurna.entity;

import jakarta.persistence.*;
import lombok.*;

import java.time.LocalDateTime;

@Entity
@Table(name = "workflow_steps")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class WorkflowStep {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @Column(name = "application_id", nullable = false)
    private Long applicationId;

    @Column(name = "scheme_id")
    private Long schemeId;

    @Column(name = "role_id")
    private Long roleId;

    @Column(name = "action_by")
    private Long actionBy;

    @Column(name = "action_type")
    private String actionType; // e.g. SUBMIT, VERIFY, APPROVE, REVERT, REJECT

    @Column(name = "from_status")
    private Integer fromStatus;

    @Column(name = "to_status")
    private Integer toStatus;

    @Column(columnDefinition = "TEXT")
    private String remarks;

    @Column(name = "created_at")
    private LocalDateTime createdAt;

    @PrePersist
    protected void onCreate() {
        createdAt = LocalDateTime.now();
    }
}
