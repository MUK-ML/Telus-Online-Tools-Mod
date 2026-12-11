export type ScheduleTab =
  | "completed"
  | "inProgress"
  | "upcoming"
  | "taWeek";

export type PcView =
  | "projectList"
  | "newProject"
  | "editProject"
  | "scheduleOverview"
  | "searchProjectData"
  | "searchTaTip"
  | "searchLogs"
  | "logAnritsuCa"
  | "logLteBands"
  | "logNrBands"
  | "logEndcCombos"
  | "logSaCombos"
  | "management"
  | "asBuilt"
  | "adminPanel";

export const EDIT_PROJECT_TABS = [
  "Summary",
  "Device Specification",
  "PC-V",
  "LTE Bands Information",
  "5G-NSA Bands Information",
  "5G-NSA Roaming Bands Information",
  "5G-SA Bands Information",
  "ACC"
] as const;

export type EditProjectTab = (typeof EDIT_PROJECT_TABS)[number];

export interface Project {
  id: number;
  mrsCount: number;
  vendor: string;
  projectName: string;
  commercialName: string;
  model: string;
  consumerM2m: string;
  tier: string;
  date: string;
  deviceLead: string;
  open: boolean;
  details: string;
  stagePhase: string;
  mrType: string;
  startDate: string;
  endDate: string;
  taDate: string;
  projectWindow: string;
  workOrder: string;
  scheduleBucket: ScheduleTab;
  taLetter: string;
  tipDocument: string;
  b4Log: string;
  b8Log: string;
  b19Log: string;
  brand: string;
  statusName: string;
  releaseName: string;
  processingType: string;
  oemCodename: string;
  msaSigned: string;
  ndaSigned: string;
  platform: string;
  deviceCategory: string;
  deviceType: string;
  projectType: string;
  brands: BrandRowState[];
  stakeholders: Record<number, number | null>;
}

export interface CaComboRow {
  comboNumber: number;
  caCombination: string;
  bcs: string;
  direction: string;
  pcc: string;
  mimo1: string;
  mimo2: string;
  mimo3: string;
  mimo4: string;
  mimo5: string;
  diffFallbackSupport: string;
}

export interface BrandRowState {
  id: number;
  name: string;
  taDate: string;
  apn: string;
  inScope: boolean;
  supported: boolean;
}

export const INITIAL_BRAND_ROWS: BrandRowState[] = [
  { id: 1, name: "TELUS", taDate: "", apn: "1", inScope: false, supported: false },
  { id: 2, name: "Koodo", taDate: "", apn: "2", inScope: false, supported: false }
];

export const VENDORS = ["Demo OEM", "Acme Devices", "Northwind Mobility"];

function defaultCharterFields(
  overrides: Partial<Project> = {}
): Pick<
  Project,
  | "statusName"
  | "releaseName"
  | "processingType"
  | "oemCodename"
  | "msaSigned"
  | "ndaSigned"
  | "platform"
  | "deviceCategory"
  | "deviceType"
  | "projectType"
  | "brands"
  | "stakeholders"
> {
  return {
    statusName: "OPEN",
    releaseName: "LAUNCH",
    processingType: "Testing",
    oemCodename: "",
    msaSigned: "NOT SIGNED",
    ndaSigned: "NOT SIGNED",
    platform: "",
    deviceCategory: "",
    deviceType: "Not Applicable",
    projectType: "",
    brands: INITIAL_BRAND_ROWS.map((row) => ({ ...row })),
    stakeholders: {},
    ...overrides
  };
}

export const INITIAL_PROJECTS: Project[] = [
  {
    id: 1,
    mrsCount: 0,
    vendor: "Demo OEM",
    projectName: "Demo Project",
    commercialName: "",
    model: "Demo Model",
    consumerM2m: "consumer",
    tier: "FULL",
    date: "2026-11-05",
    deviceLead: "Local Admin",
    open: true,
    details: "Demo project for local-dev",
    stagePhase: "LAUNCH TA Date",
    mrType: "Not Applicable",
    startDate: "2026-11-06",
    endDate: "2026-11-20",
    taDate: "",
    projectWindow: "11",
    workOrder: "None",
    scheduleBucket: "completed",
    taLetter: "",
    tipDocument: "",
    b4Log: "",
    b8Log: "",
    b19Log: "",
    brand: "TELUS",
    ...defaultCharterFields({
      oemCodename: "Demo",
      deviceCategory: "Handset",
      projectType: "New Device",
      brands: [
        { id: 1, name: "TELUS", taDate: "", apn: "1", inScope: true, supported: true },
        { id: 2, name: "Koodo", taDate: "", apn: "2", inScope: false, supported: false }
      ],
      stakeholders: { 1: 1 }
    })
  },
  {
    id: 2,
    mrsCount: 2,
    vendor: "Acme Devices",
    projectName: "Alpha Handset",
    commercialName: "Alpha X",
    model: "AX-100",
    consumerM2m: "consumer",
    tier: "FULL",
    date: "2026-12-01",
    deviceLead: "Local Admin",
    open: true,
    details: "In-progress certification",
    stagePhase: "IOT Lab",
    mrType: "New",
    startDate: "2026-12-01",
    endDate: "2026-12-15",
    taDate: "2026-12-10",
    projectWindow: "14",
    workOrder: "WO-1001",
    scheduleBucket: "inProgress",
    taLetter: "Pending",
    tipDocument: "",
    b4Log: "Uploaded",
    b8Log: "",
    b19Log: "",
    brand: "Acme",
    ...defaultCharterFields({
      oemCodename: "Alpha",
      platform: "Android",
      deviceCategory: "Handset",
      deviceType: "Smartphone",
      projectType: "New Device",
      brands: [
        {
          id: 1,
          name: "TELUS",
          taDate: "2026-12-10",
          apn: "1",
          inScope: true,
          supported: true
        },
        { id: 2, name: "Koodo", taDate: "", apn: "2", inScope: false, supported: false }
      ]
    })
  },
  {
    id: 3,
    mrsCount: 1,
    vendor: "Northwind Mobility",
    projectName: "Beta Tablet",
    commercialName: "Beta Tab",
    model: "BT-50",
    consumerM2m: "M2M",
    tier: "LITE",
    date: "2026-12-20",
    deviceLead: "Local Admin",
    open: true,
    details: "Upcoming kickoff",
    stagePhase: "Kickoff",
    mrType: "Refresh",
    startDate: "2026-12-20",
    endDate: "2027-01-10",
    taDate: "2026-12-22",
    projectWindow: "21",
    workOrder: "None",
    scheduleBucket: "upcoming",
    taLetter: "",
    tipDocument: "Draft",
    b4Log: "",
    b8Log: "",
    b19Log: "",
    brand: "Northwind",
    ...defaultCharterFields({
      oemCodename: "Beta",
      deviceCategory: "Tablet",
      deviceType: "Tablet",
      projectType: "Refresh"
    })
  },
  {
    id: 4,
    mrsCount: 0,
    vendor: "Demo OEM",
    projectName: "Gamma Modem",
    commercialName: "Gamma M",
    model: "GM-9",
    consumerM2m: "M2M",
    tier: "FULL",
    date: "2026-12-08",
    deviceLead: "Local Admin",
    open: true,
    details: "TA date this week",
    stagePhase: "TA Review",
    mrType: "New",
    startDate: "2026-12-05",
    endDate: "2026-12-12",
    taDate: "2026-12-09",
    projectWindow: "7",
    workOrder: "WO-1002",
    scheduleBucket: "taWeek",
    taLetter: "Ready",
    tipDocument: "Ready",
    b4Log: "",
    b8Log: "Uploaded",
    b19Log: "",
    brand: "Demo",
    ...defaultCharterFields({
      oemCodename: "Gamma",
      deviceCategory: "Module",
      deviceType: "Modem",
      projectType: "New Device"
    })
  }
];

export const SAMPLE_CA_ROWS: CaComboRow[] = [
  {
    comboNumber: 1,
    caCombination: "CA_2A-2A",
    bcs: "BCS 0",
    direction: "DL",
    pcc: "2A",
    mimo1: "2x2",
    mimo2: "2x2",
    mimo3: "",
    mimo4: "",
    mimo5: "",
    diffFallbackSupport: "Yes"
  },
  {
    comboNumber: 2,
    caCombination: "CA_2A-66A",
    bcs: "BCS 1",
    direction: "DL",
    pcc: "2A",
    mimo1: "4x4",
    mimo2: "2x2",
    mimo3: "",
    mimo4: "",
    mimo5: "",
    diffFallbackSupport: "No"
  }
];

export const PROJECT_DATA_FIELDS = [
  "Project Name",
  "Commercial Name",
  "Model",
  "Vendor",
  "Device Lead",
  "Tier"
];

export const CONSUMER_OPTIONS = ["consumer", "M2M"];
export const PROCESSING_TYPE_OPTIONS = ["Testing", "Documentation Record Only"];
export const TIER_OPTIONS = ["FULL", "Tier 1", "Tier 2", "Tier 3", "Grey Market"];
export const YES_NO_OPTIONS = ["Yes", "No", "N/A"];
export const SIGNED_OPTIONS = ["NOT SIGNED", "SIGNED", "N/A"];
export const PLATFORM_OPTIONS = ["Android", "iOS", "Other"];
export const DEVICE_CATEGORY_OPTIONS = [
  "Handset",
  "Tablet",
  "Module",
  "Wearable",
  "IoT"
];
export const DEVICE_TYPE_OPTIONS = [
  "Not Applicable",
  "Smartphone",
  "Feature Phone",
  "Tablet",
  "Modem",
  "Other"
];
export const PROJECT_TYPE_OPTIONS = [
  "New Device",
  "Refresh",
  "Carrier Aggregation",
  "Software Only"
];
export const MR_TYPE_OPTIONS = [
  "Not Applicable",
  "None",
  "New",
  "Refresh",
  "Maintenance"
];
export const APN_OPTIONS = [
  { id: "1", label: "TELUS ISP" },
  { id: "2", label: "Koodo ISP" },
  { id: "10", label: "Public Mobile" }
];

export interface StakeholderOption {
  id: number;
  company: string;
  name: string;
  email: string;
}

export interface StakeholderGroup {
  id: number;
  label: string;
  options: StakeholderOption[];
}

export const STAKEHOLDER_GROUPS: StakeholderGroup[] = [
  {
    id: 1,
    label: "Device Lead",
    options: [
      {
        id: 1,
        company: "TELUS",
        name: "Local Admin",
        email: "admin@localhost.local"
      }
    ]
  },
  {
    id: 2,
    label: "PD Assignment",
    options: [
      { id: 2, company: "TELUS", name: "Assignment Lead", email: "pd.assign@localhost.local" }
    ]
  },
  {
    id: 3,
    label: "PD Realization",
    options: [
      { id: 3, company: "TELUS", name: "Realization Lead", email: "pd.real@localhost.local" }
    ]
  },
  {
    id: 4,
    label: "TS Program Manager",
    options: [
      { id: 4, company: "TELUS", name: "TS Manager", email: "ts.pm@localhost.local" }
    ]
  },
  {
    id: 5,
    label: "Vendor Contact",
    options: [
      { id: 5, company: "Demo OEM", name: "OEM Contact", email: "oem@example.com" }
    ]
  },
  {
    id: 6,
    label: "Lab Contact",
    options: [
      { id: 6, company: "TELUS Lab", name: "Lab Contact", email: "lab@localhost.local" }
    ]
  }
];

export interface NewProjectInput {
  consumer: string;
  processingType: string;
  tier: string;
  vendor: string;
  modelNumber: string;
  oemCodename: string;
  msaSigned: string;
  ndaSigned: string;
  platform: string;
  deviceCategory: string;
  deviceType: string;
  projectType: string;
  maintenanceReleaseType: string;
  projectDetails: string;
  brands: BrandRowState[];
  stakeholders: Record<number, number | null>;
  draft: boolean;
}

export interface PcProvider {
  listProjects(): Promise<Project[]>;
  getProject(id: number): Promise<Project | undefined>;
  saveNewProject(input: NewProjectInput): Promise<Project>;
  updateProject(id: number, input: NewProjectInput): Promise<Project>;
}

function cloneProject(project: Project): Project {
  return {
    ...project,
    brands: project.brands.map((row) => ({ ...row })),
    stakeholders: { ...project.stakeholders }
  };
}

export function createPcProvider(
  initial: Project[] = INITIAL_PROJECTS
): PcProvider {
  let projects = initial.map((project) => cloneProject(project));
  let nextId = Math.max(0, ...projects.map((project) => project.id)) + 1;

  return {
    async listProjects() {
      return projects.map((project) => cloneProject(project));
    },
    async getProject(id) {
      const found = projects.find((project) => project.id === id);
      return found ? cloneProject(found) : undefined;
    },
    async saveNewProject(input) {
      const today = "2026-12-07";
      const primaryBrand =
        input.brands.find((brand) => brand.inScope)?.name ??
        input.brands.find((brand) => brand.supported)?.name ??
        "";
      const created: Project = {
        id: nextId++,
        mrsCount: 0,
        vendor: input.vendor || "Unknown Vendor",
        projectName: input.modelNumber || input.oemCodename || "New Project",
        commercialName: input.oemCodename,
        model: input.modelNumber,
        consumerM2m: input.consumer || "consumer",
        tier: input.tier || "FULL",
        date: today,
        deviceLead: "Local Admin",
        open: true,
        details: input.projectDetails,
        stagePhase: input.draft ? "Draft" : "Kickoff",
        mrType: input.maintenanceReleaseType,
        startDate: today,
        endDate: today,
        taDate: input.brands.find((brand) => brand.taDate)?.taDate ?? "",
        projectWindow: "0",
        workOrder: "None",
        scheduleBucket: "upcoming",
        taLetter: "",
        tipDocument: "",
        b4Log: "",
        b8Log: "",
        b19Log: "",
        brand: primaryBrand,
        statusName: "OPEN",
        releaseName: "LAUNCH",
        processingType: input.processingType || "Testing",
        oemCodename: input.oemCodename,
        msaSigned: input.msaSigned || "NOT SIGNED",
        ndaSigned: input.ndaSigned || "NOT SIGNED",
        platform: input.platform,
        deviceCategory: input.deviceCategory,
        deviceType: input.deviceType || "Not Applicable",
        projectType: input.projectType,
        brands: input.brands.map((row) => ({ ...row })),
        stakeholders: { ...input.stakeholders }
      };
      projects = [...projects, created];
      return cloneProject(created);
    },
    async updateProject(id, input) {
      const index = projects.findIndex((project) => project.id === id);
      if (index < 0) {
        throw new Error(`Project ${id} not found`);
      }
      const current = projects[index];
      const primaryBrand =
        input.brands.find((brand) => brand.inScope)?.name ??
        input.brands.find((brand) => brand.supported)?.name ??
        current.brand;
      const updated: Project = {
        ...current,
        vendor: input.vendor || current.vendor,
        projectName: current.projectName || input.modelNumber || current.model,
        commercialName: input.oemCodename || current.commercialName,
        model: input.modelNumber || current.model,
        consumerM2m: input.consumer || current.consumerM2m,
        tier: input.tier || current.tier,
        details: input.projectDetails,
        mrType: input.maintenanceReleaseType,
        taDate: input.brands.find((brand) => brand.taDate)?.taDate ?? current.taDate,
        brand: primaryBrand,
        processingType: input.processingType || current.processingType,
        oemCodename: input.oemCodename,
        msaSigned: input.msaSigned || current.msaSigned,
        ndaSigned: input.ndaSigned || current.ndaSigned,
        platform: input.platform,
        deviceCategory: input.deviceCategory,
        deviceType: input.deviceType || current.deviceType,
        projectType: input.projectType,
        brands: input.brands.map((row) => ({ ...row })),
        stakeholders: { ...input.stakeholders },
        stagePhase: input.draft ? current.stagePhase : current.stagePhase
      };
      projects = projects.map((project, i) =>
        i === index ? updated : project
      );
      return cloneProject(updated);
    }
  };
}

export let pcProvider = createPcProvider();

export function resetPcProvider(): void {
  pcProvider = createPcProvider();
}
