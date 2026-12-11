export interface ItUser {
  id: number;
  username: string;
  firstName: string;
  lastName: string;
  email: string;
  groupId: number;
  groupName: string;
  enabled: boolean;
  createdIssues: number;
}

export interface NewUserInput {
  groupId: number;
  firstName: string;
  lastName: string;
  email: string;
  enabled: boolean;
  projectIds: number[];
}

export interface ItGroup {
  id: number;
  name: string;
  primesGroup: boolean;
  categories: string[];
  modules: string[];
  defaultFields: string[];
  fieldAccess: Array<{ field: string; section: string; type: string; access: "Read" | "Read & Write" }>;
}

export interface NewGroupInput {
  name: string;
  primesGroup: boolean;
  categories: string[];
  modules: string[];
  defaultFields: string[];
  fieldAccess: Array<{ field: string; section: string; type: string; access: "Read" | "Read & Write"; selected: boolean }>;
}

export interface SystemTableItem {
  id: number;
  name: string;
  issueCount: number;
  extra?: string;
}

export const GROUP_CATEGORY_OPTIONS = ["General"];

export const GROUP_MODULE_OPTIONS = [
  "Add Issue",
  "Users",
  "Groups",
  "TIP Documents",
  "Export",
  "Import",
  "Reports",
  "Notifications"
];

export const GROUP_DEFAULT_FIELD_OPTIONS = [
  "Issue #",
  "Brief",
  "Status",
  "Date Discovered",
  "Multi-Brands"
];

export const GROUP_FIELD_ACCESS_OPTIONS: Array<{
  field: string;
  section: string;
  type: string;
}> = [
  { field: "Brief", section: "Submission", type: "Input Text" },
  { field: "Project", section: "Submission", type: "Dropdown Menu" },
  { field: "Issue State", section: "Submission", type: "Dropdown Menu" },
  { field: "Category", section: "Submission", type: "Dropdown Menu" },
  { field: "Functional Area", section: "Submission", type: "Dropdown Menu" },
  { field: "Found in Phase", section: "Submission", type: "Dropdown Menu" },
  { field: "Detailed description", section: "Submission", type: "Memo" },
  { field: "OEM/Vendor", section: "Assessment", type: "Dropdown Menu" },
  { field: "Technical Impact", section: "Assessment", type: "Dropdown Menu" },
  {
    field: "Technical Probability",
    section: "Assessment",
    type: "Dropdown Menu"
  },
  {
    field: "Vendor Comments",
    section: "Vendor Activities/Comments",
    type: "Memo"
  }
];

export const USER_PROJECT_OPTIONS = [
  { id: 1, name: "Demo Device Program" },
  { id: 2, name: "Local Dev Handset" },
  { id: 3, name: "Demo OEM Tablet" }
];

export const INITIAL_GROUPS: ItGroup[] = [
  {
    id: 1,
    name: "Administrators",
    primesGroup: true,
    categories: ["General"],
    modules: [...GROUP_MODULE_OPTIONS],
    defaultFields: [...GROUP_DEFAULT_FIELD_OPTIONS],
    fieldAccess: GROUP_FIELD_ACCESS_OPTIONS.map((field) => ({
      ...field,
      access: "Read & Write" as const
    }))
  }
];

export const INITIAL_USERS: ItUser[] = [
  {
    id: 1,
    username: "local.admin",
    firstName: "Local",
    lastName: "Admin",
    email: "local.admin@telus.com",
    groupId: 1,
    groupName: "Administrators",
    enabled: true,
    createdIssues: 3
  }
];

export const INITIAL_SYSTEM_TABLES = {
  bands: [{ id: 1, name: "Band 4", issueCount: 1 }] as SystemTableItem[],
  carriers: [{ id: 1, name: "TELUS", issueCount: 1 }] as SystemTableItem[],
  functionalAreas: [
    { id: 1, name: "RF", issueCount: 1, extra: "General" }
  ] as SystemTableItem[],
  phases: [
    { id: 1, name: "Lab", issueCount: 0 },
    { id: 2, name: "Lab Validation", issueCount: 1 }
  ] as SystemTableItem[],
  oems: [{ id: 1, name: "Demo OEM", issueCount: 1 }] as SystemTableItem[],
  appVersion: "local-dev"
};
