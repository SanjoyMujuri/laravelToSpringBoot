export interface JwtAuthResponse {
  accessToken: string;
  tokenType: string;
  userId: number;
  name: string;
  email: string;
  roles: string[];
  officeId?: number;
  districtCode?: number;
  blockCode?: number;
}
