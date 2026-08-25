export interface Beneficiary {
  applicationId: number;
  beneficiaryId?: number;
  schemeId?: number;
  benFname: string;
  benMname?: string;
  benLname?: string;
  gender: string;
  dob?: string;
  age?: number;
  fatherName: string;
  motherName?: string;
  caste?: string;
  rationCardNo: string;
  createdByDistCode?: number;
  createdByLocalBodyCode?: number;
  nextLevelRoleId: number; // 0=Draft, 10=Submitted, 18=Verified, 30=Approved, -100=Rejected
  isApproved?: number;
  isRejected?: number;
  contact?: {
    mobileNo: string;
    email?: string;
    districtCode: number;
    blockUlbCode: number;
    gpWardCode?: number;
    policeStation?: string;
    postOffice?: string;
    pincode?: string;
  };
  bank?: {
    bankName: string;
    branchName: string;
    bankIfsc: string;
    bankAccountNo: string;
  };
}
