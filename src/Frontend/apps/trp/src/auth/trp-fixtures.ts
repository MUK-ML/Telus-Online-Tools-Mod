export type TrpView =
  | "projectList"
  | "scoreProject"
  | "adminTool"
  | "projectDetails"
  | "validationProgress"
  | "addProject"
  | "editProject";

export interface TrpProject {
  id: number;
  vendor: string;
  projectName: string;
  modelName: string;
  modelNumber: string;
  brand: string;
  tier: string;
  category: string;
  deviceLead: string;
  phase: string;
  phaseInfo: string;
  projectFolder: string;
  inScopeTestAreas: string;
  inScopeScopeBundles: string;
  details: string;
  status: string;
  completedPhase: string[];
  cancelled: boolean;
}

export const DEMO_TRP_VENDORS = ["Local OEM"] as const;
export const DEMO_TRP_DEVICE_LEADS = ["Admin"] as const;

export const DEMO_TRP_PROJECTS: TrpProject[] = [
  {
    id: 1,
    vendor: "Local OEM",
    projectName: "Local Dev Device",
    modelName: "Demo Model",
    modelNumber: "DM-1",
    brand: "TELUS",
    tier: "Tier 2",
    category: "Smartphone",
    deviceLead: "Admin",
    phase: "IOT",
    phaseInfo: "TRP version: no version assigned yet",
    projectFolder: "/local-dev",
    inScopeTestAreas: "",
    inScopeScopeBundles: "",
    details: "Seed project for list screens",
    status: "Active",
    completedPhase: [],
    cancelled: false
  }
];

export interface TrpProvider {
  listProjects: () => Promise<TrpProject[]>;
  getProject: (id: number) => Promise<TrpProject | undefined>;
}

function cloneProjects(): TrpProject[] {
  return DEMO_TRP_PROJECTS.map((row) => ({
    ...row,
    completedPhase: [...row.completedPhase]
  }));
}

export function createTrpProvider(): TrpProvider {
  return {
    async listProjects() {
      return cloneProjects();
    },
    async getProject(id) {
      return cloneProjects().find((row) => row.id === id);
    }
  };
}

export const trpProvider = createTrpProvider();
