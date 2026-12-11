import { createContext, ReactNode, useContext, useMemo } from "react";
import type { MockToolEntry } from "../auth/demo-auth-provider";

export interface PortalNavValue {
  tools: MockToolEntry[];
  activeToolRoute: string | null;
  onSelectTool: (route: string) => void;
  onHome: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
}

const PortalNavContext = createContext<PortalNavValue | null>(null);

export function PortalNavProvider({
  value,
  children
}: {
  value: PortalNavValue;
  children: ReactNode;
}) {
  const memo = useMemo(() => value, [value]);
  return (
    <PortalNavContext.Provider value={memo}>{children}</PortalNavContext.Provider>
  );
}

export function usePortalNav(): PortalNavValue | null {
  return useContext(PortalNavContext);
}
