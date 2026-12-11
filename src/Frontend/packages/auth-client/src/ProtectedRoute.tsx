import type { ReactNode } from "react";
import type { AuthenticationStatus } from "./auth-client";

export interface ProtectedRouteProps {
  authenticationStatus: AuthenticationStatus | null;
  fallback: ReactNode;
  children: ReactNode;
}

export function ProtectedRoute({
  authenticationStatus,
  fallback,
  children
}: ProtectedRouteProps) {
  return authenticationStatus?.authenticated ? children : fallback;
}
