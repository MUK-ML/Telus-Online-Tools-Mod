export type ItView =
  | "viewIssues"
  | "editIssue"
  | "addIssue"
  | "users"
  | "addUser"
  | "groups"
  | "addGroup"
  | "systemTables"
  | "tipDocuments"
  | "export"
  | "import"
  | "reports";

export type {
  ItGroup,
  ItUser,
  NewGroupInput,
  NewUserInput,
  SystemTableItem
} from "./it-admin-data";

export {
  GROUP_CATEGORY_OPTIONS,
  GROUP_DEFAULT_FIELD_OPTIONS,
  GROUP_FIELD_ACCESS_OPTIONS,
  GROUP_MODULE_OPTIONS,
  INITIAL_GROUPS,
  INITIAL_SYSTEM_TABLES,
  INITIAL_USERS,
  USER_PROJECT_OPTIONS
} from "./it-admin-data";

import {
  INITIAL_GROUPS,
  INITIAL_SYSTEM_TABLES,
  INITIAL_USERS,
  type ItGroup,
  type ItUser,
  type NewGroupInput,
  type NewUserInput
} from "./it-admin-data";

export type IssueTabId =
  | "submission"
  | "assessment"
  | "vendorComments"
  | "reporter"
  | "history";

export interface IssueRow {
  id: number;
  issueNumber: number;
  brief: string;
  status: "Open" | "Closed" | "Deferred" | "Deleted";
  dateDiscovered: string;
  daysOpened: number;
  deleted: boolean;
  project: string;
  vendor: string;
  priority: string;
}

export interface IssueDetail extends IssueRow {
  projectCodeName: string;
  category: string;
  functionalArea: string;
  foundInPhase: string;
  detailedDescription: string;
  lockedByCategory: boolean;
  internalUseOnly: boolean;
  assessmentNotes: string;
  vendorComments: string;
  reporterComments: string;
  history: Array<{ when: string; who: string; action: string }>;
}

export const ISSUE_TABS: Array<{ id: IssueTabId; label: string }> = [
  { id: "submission", label: "Submission" },
  { id: "assessment", label: "Assessment" },
  { id: "vendorComments", label: "Vendor Activities/Comments" },
  // Legacy falls back to raw key when category lang entry is missing.
  { id: "reporter", label: "issues_tab_reporter" },
  { id: "history", label: "History" }
];

export const ADD_ISSUE_TABS: Array<{ id: Exclude<IssueTabId, "history">; label: string }> = [
  { id: "submission", label: "Submission" },
  { id: "assessment", label: "Assessment" },
  { id: "vendorComments", label: "Vendor Activities/Comments" },
  { id: "reporter", label: "issues_tab_reporter" }
];

export const PROJECT_OPTIONS = [
  "All Projects",
  "Local Dev Handset",
  "Demo OEM Tablet",
  "Demo Device Program"
];

export const PROJECT_CODE_OPTIONS = [
  "Demo Device Program",
  "Local Dev Handset",
  "Demo OEM Tablet"
];

export const ISSUE_STATE_OPTIONS = ["Open", "Closed", "Deferred"] as const;

export const CATEGORY_OPTIONS = ["General", "Network", "Voice", "Messaging", "RF"];

export const FUNCTIONAL_AREA_OPTIONS = ["RF", "Data", "IMS", "MMS", "SIM"];

export const FOUND_IN_PHASE_OPTIONS = [
  "Lab Validation",
  "IOT",
  "Field Trial",
  "Production"
];

export const VENDOR_OPTIONS = ["All Vendors", "Demo OEM", "Acme Devices"];

export const PROFILE_OPTIONS = ["System Default", "Vendors", "ISV"];

export const FILTER_OPTIONS = [
  "--- Select Filter / No Filter ---",
  "Open Issues",
  "Closed Issues",
  "Priority 1"
];

export interface NewIssueInput {
  brief: string;
  internalUseOnly: boolean;
  projectCodeName: string;
  status: IssueDetail["status"];
  category: string;
  functionalArea: string;
  foundInPhase: string;
  detailedDescription: string;
  assessmentNotes: string;
  vendorComments: string;
  reporterComments: string;
  vendor: string;
  priority: string;
}

export const INITIAL_ISSUES: IssueDetail[] = [
  {
    id: 1,
    issueNumber: 1,
    brief: "Sample open issue for local-dev",
    status: "Open",
    dateDiscovered: "2026-11-05",
    daysOpened: 33,
    deleted: false,
    project: "Demo Device Program",
    projectCodeName: "Demo Device Program",
    vendor: "Demo OEM",
    priority: "Priority 2",
    category: "General",
    functionalArea: "RF",
    foundInPhase: "Lab Validation",
    detailedDescription: "",
    lockedByCategory: true,
    internalUseOnly: false,
    assessmentNotes: "Awaiting RF lab retest after APN correction.",
    vendorComments: "OEM investigating RF path in lab build.",
    reporterComments: "Reported during local-dev smoke run.",
    history: [
      {
        when: "2026-11-05 09:14",
        who: "Local Admin",
        action: "Issue created"
      },
      {
        when: "2026-11-06 11:02",
        who: "Local Admin",
        action: "Category set to General"
      }
    ]
  },
  {
    id: 2,
    issueNumber: 2,
    brief: "SIM APN provisioning mismatch on Koodo brand",
    status: "Open",
    dateDiscovered: "2026-11-20",
    daysOpened: 18,
    deleted: false,
    project: "Local Dev Handset",
    projectCodeName: "Local Dev Handset",
    vendor: "Demo OEM",
    priority: "Priority 1",
    category: "Network",
    functionalArea: "Data",
    foundInPhase: "IOT",
    detailedDescription: "Koodo APN fails first attach after factory reset.",
    lockedByCategory: false,
    internalUseOnly: false,
    assessmentNotes: "",
    vendorComments: "",
    reporterComments: "",
    history: [
      {
        when: "2026-11-20 14:22",
        who: "Local Admin",
        action: "Issue created"
      }
    ]
  },
  {
    id: 3,
    issueNumber: 3,
    brief: "VoLTE registration failure in band 66",
    status: "Closed",
    dateDiscovered: "2026-10-12",
    daysOpened: 12,
    deleted: false,
    project: "Demo OEM Tablet",
    projectCodeName: "Demo OEM Tablet",
    vendor: "Acme Devices",
    priority: "Priority 1",
    category: "Voice",
    functionalArea: "IMS",
    foundInPhase: "Lab Validation",
    detailedDescription: "IMS registration timeout on B66 only.",
    lockedByCategory: false,
    internalUseOnly: false,
    assessmentNotes: "Closed after OEM modem config update.",
    vendorComments: "Fixed in SW 1.2.3.",
    reporterComments: "",
    history: [
      {
        when: "2026-10-12 08:40",
        who: "Local Admin",
        action: "Issue created"
      },
      {
        when: "2026-10-24 16:05",
        who: "Local Admin",
        action: "Status changed to Closed"
      }
    ]
  },
  {
    id: 4,
    issueNumber: 4,
    brief: "Deleted duplicate of MMS attachment crash",
    status: "Deleted",
    dateDiscovered: "2026-09-01",
    daysOpened: 5,
    deleted: true,
    project: "Local Dev Handset",
    projectCodeName: "Local Dev Handset",
    vendor: "Demo OEM",
    priority: "Priority 3",
    category: "Messaging",
    functionalArea: "MMS",
    foundInPhase: "Field Trial",
    detailedDescription: "Duplicate of issue #2.",
    lockedByCategory: false,
    internalUseOnly: true,
    assessmentNotes: "",
    vendorComments: "",
    reporterComments: "",
    history: [
      {
        when: "2026-09-01 10:00",
        who: "Local Admin",
        action: "Issue created"
      },
      {
        when: "2026-09-06 09:30",
        who: "Local Admin",
        action: "Issue deleted"
      }
    ]
  }
];

export interface ItProvider {
  listIssues(includeDeleted?: boolean): Promise<IssueRow[]>;
  getIssue(id: number): Promise<IssueDetail | undefined>;
  createIssue(input: NewIssueInput): Promise<IssueDetail>;
  deleteIssue(id: number): Promise<void>;
  listUsers(): Promise<ItUser[]>;
  createUser(input: NewUserInput): Promise<ItUser>;
  deleteUser(id: number): Promise<void>;
  listGroups(): Promise<ItGroup[]>;
  createGroup(input: NewGroupInput): Promise<ItGroup>;
  deleteGroup(id: number): Promise<void>;
  getSystemTables(): Promise<typeof INITIAL_SYSTEM_TABLES>;
  saveAppVersion(version: string): Promise<string>;
}

function toRow(issue: IssueDetail): IssueRow {
  return {
    id: issue.id,
    issueNumber: issue.issueNumber,
    brief: issue.brief,
    status: issue.status,
    dateDiscovered: issue.dateDiscovered,
    daysOpened: issue.daysOpened,
    deleted: issue.deleted,
    project: issue.project,
    vendor: issue.vendor,
    priority: issue.priority
  };
}

export function createItProvider(
  initial: IssueDetail[] = INITIAL_ISSUES
): ItProvider {
  let issues = initial.map((issue) => ({
    ...issue,
    history: issue.history.map((entry) => ({ ...entry }))
  }));
  let users = INITIAL_USERS.map((user) => ({ ...user }));
  let groups = INITIAL_GROUPS.map((group) => ({
    ...group,
    categories: [...group.categories],
    modules: [...group.modules],
    defaultFields: [...group.defaultFields],
    fieldAccess: group.fieldAccess.map((field) => ({ ...field }))
  }));
  let systemTables = {
    ...INITIAL_SYSTEM_TABLES,
    bands: INITIAL_SYSTEM_TABLES.bands.map((item) => ({ ...item })),
    carriers: INITIAL_SYSTEM_TABLES.carriers.map((item) => ({ ...item })),
    functionalAreas: INITIAL_SYSTEM_TABLES.functionalAreas.map((item) => ({
      ...item
    })),
    phases: INITIAL_SYSTEM_TABLES.phases.map((item) => ({ ...item })),
    oems: INITIAL_SYSTEM_TABLES.oems.map((item) => ({ ...item }))
  };
  let nextId = Math.max(0, ...issues.map((issue) => issue.id)) + 1;
  let nextNumber =
    Math.max(0, ...issues.map((issue) => issue.issueNumber)) + 1;
  let nextUserId = Math.max(0, ...users.map((user) => user.id)) + 1;
  let nextGroupId = Math.max(0, ...groups.map((group) => group.id)) + 1;

  return {
    async listIssues(includeDeleted = false) {
      return issues
        .filter((issue) => includeDeleted || !issue.deleted)
        .map((issue) => toRow(issue));
    },
    async getIssue(id) {
      const found = issues.find((issue) => issue.id === id);
      return found
        ? {
            ...found,
            history: found.history.map((entry) => ({ ...entry }))
          }
        : undefined;
    },
    async createIssue(input) {
      const created: IssueDetail = {
        id: nextId++,
        issueNumber: nextNumber++,
        brief: input.brief.trim(),
        status: input.status === "Deleted" ? "Open" : input.status,
        dateDiscovered: "2026-12-08",
        daysOpened: 0,
        deleted: false,
        project: input.projectCodeName,
        projectCodeName: input.projectCodeName,
        vendor: input.vendor || "Demo OEM",
        priority: input.priority || "Priority 2",
        category: input.category,
        functionalArea: input.functionalArea,
        foundInPhase: input.foundInPhase,
        detailedDescription: input.detailedDescription.trim(),
        lockedByCategory: false,
        internalUseOnly: input.internalUseOnly,
        assessmentNotes: input.assessmentNotes.trim(),
        vendorComments: input.vendorComments.trim(),
        reporterComments: input.reporterComments.trim(),
        history: [
          {
            when: "2026-12-08 19:21",
            who: "Local Admin",
            action: "Issue created"
          }
        ]
      };
      issues = [...issues, created];
      return {
        ...created,
        history: created.history.map((entry) => ({ ...entry }))
      };
    },
    async deleteIssue(id) {
      issues = issues.map((issue) =>
        issue.id === id
          ? { ...issue, deleted: true, status: "Deleted" as const }
          : issue
      );
    },
    async listUsers() {
      return users.map((user) => ({ ...user }));
    },
    async createUser(input) {
      const group = groups.find((entry) => entry.id === input.groupId);
      const username = `${input.firstName}.${input.lastName}`
        .toLowerCase()
        .replace(/\s+/g, ".");
      const created: ItUser = {
        id: nextUserId++,
        username,
        firstName: input.firstName.trim(),
        lastName: input.lastName.trim(),
        email: input.email.trim(),
        groupId: input.groupId,
        groupName: group?.name ?? "Unknown",
        enabled: input.enabled,
        createdIssues: 0
      };
      users = [...users, created];
      return { ...created };
    },
    async deleteUser(id) {
      users = users.filter((user) => user.id !== id);
    },
    async listGroups() {
      return groups.map((group) => ({
        ...group,
        categories: [...group.categories],
        modules: [...group.modules],
        defaultFields: [...group.defaultFields],
        fieldAccess: group.fieldAccess.map((field) => ({ ...field }))
      }));
    },
    async createGroup(input) {
      const created: ItGroup = {
        id: nextGroupId++,
        name: input.name.trim(),
        primesGroup: input.primesGroup,
        categories: [...input.categories],
        modules: [...input.modules],
        defaultFields: [...input.defaultFields],
        fieldAccess: input.fieldAccess
          .filter((field) => field.selected)
          .map(({ field, section, type, access }) => ({
            field,
            section,
            type,
            access
          }))
      };
      groups = [...groups, created];
      return {
        ...created,
        categories: [...created.categories],
        modules: [...created.modules],
        defaultFields: [...created.defaultFields],
        fieldAccess: created.fieldAccess.map((field) => ({ ...field }))
      };
    },
    async deleteGroup(id) {
      if (id === 1) {
        throw new Error("Cannot delete System Admin Group.");
      }
      groups = groups.filter((group) => group.id !== id);
    },
    async getSystemTables() {
      return {
        ...systemTables,
        bands: systemTables.bands.map((item) => ({ ...item })),
        carriers: systemTables.carriers.map((item) => ({ ...item })),
        functionalAreas: systemTables.functionalAreas.map((item) => ({
          ...item
        })),
        phases: systemTables.phases.map((item) => ({ ...item })),
        oems: systemTables.oems.map((item) => ({ ...item }))
      };
    },
    async saveAppVersion(version) {
      systemTables = { ...systemTables, appVersion: version.trim() };
      return systemTables.appVersion;
    }
  };
}

export let itProvider = createItProvider();

export function resetItProvider(): void {
  itProvider = createItProvider();
}
