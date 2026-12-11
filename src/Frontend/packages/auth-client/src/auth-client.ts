export interface AuthenticationStatus {
  authenticated: boolean;
}

export interface AuthenticationAdapter {
  getStatus(): Promise<AuthenticationStatus>;
}
