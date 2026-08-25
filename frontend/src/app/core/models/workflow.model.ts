export interface WorkflowActionRequest {
  applicationId: number;
  targetStatus: number;
  actionType?: string;
  remarks?: string;
}

export interface WorkflowStepAudit {
  id: number;
  applicationId: number;
  roleId: number;
  actionBy: number;
  actionType: string;
  fromStatus: number;
  toStatus: number;
  remarks: string;
  createdAt: string;
}
