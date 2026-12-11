export interface OnlineTool {
  id: number;
  name: string;
  loginUrl: string;
  preferenceMatch: string;
  passcode: string;
  enabled: boolean;
  linkedUsers: number;
}

export interface UserGroup {
  id: number;
  name: string;
  description: string;
  adminAccess: boolean;
  toolIds: number[];
  usersCount: number;
}

export interface SystemEntitiesSnapshot {
  tools: OnlineTool[];
  groups: UserGroup[];
}

export const INITIAL_ONLINE_TOOLS: OnlineTool[] = [
  {
    id: 10,
    name: "As-Built (stub)",
    loginUrl: "http://localhost/asbuilt",
    preferenceMatch: "asbuilt",
    passcode: "demo-pass",
    enabled: false,
    linkedUsers: 0
  },
  {
    id: 1,
    name: "Chamber",
    loginUrl: "http://localhost/chamber",
    preferenceMatch: "chamber",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 2,
    name: "Inventory",
    loginUrl: "http://localhost/inventory",
    preferenceMatch: "inventory",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 3,
    name: "Issue Tracker",
    loginUrl: "http://localhost/issues",
    preferenceMatch: "issues",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 4,
    name: "Post Launch",
    loginUrl: "http://localhost/postlaunch",
    preferenceMatch: "postlaunch",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 5,
    name: "Project Charter",
    loginUrl: "http://localhost/pc",
    preferenceMatch: "pc",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 6,
    name: "RMS",
    loginUrl: "http://localhost/rms",
    preferenceMatch: "rms",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 7,
    name: "Testline Inventory",
    loginUrl: "http://localhost/testline",
    preferenceMatch: "testline",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 8,
    name: "TRP",
    loginUrl: "http://localhost/trp",
    preferenceMatch: "trp",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  },
  {
    id: 9,
    name: "TRPMS",
    loginUrl: "http://localhost/trpms",
    preferenceMatch: "trpms",
    passcode: "demo-pass",
    enabled: true,
    linkedUsers: 1
  }
];

const allEnabledToolIds = INITIAL_ONLINE_TOOLS.map((tool) => tool.id);

export const INITIAL_USER_GROUPS: UserGroup[] = [
  {
    id: 1,
    name: "Administrators",
    description: "Local admin group",
    adminAccess: true,
    toolIds: [...allEnabledToolIds],
    usersCount: 1
  },
  {
    id: 2,
    name: "General Users",
    description: "Default users",
    adminAccess: false,
    toolIds: [...allEnabledToolIds],
    usersCount: 0
  }
];

export interface SystemEntitiesProvider {
  listTools(): Promise<OnlineTool[]>;
  getTool(id: number): Promise<OnlineTool | undefined>;
  saveTool(tool: Omit<OnlineTool, "id" | "linkedUsers"> & { id?: number }): Promise<OnlineTool>;
  listGroups(): Promise<UserGroup[]>;
  getGroup(id: number): Promise<UserGroup | undefined>;
  saveGroup(
    group: Omit<UserGroup, "id" | "usersCount"> & { id?: number }
  ): Promise<UserGroup>;
}

export function createSystemEntitiesProvider(
  initialTools: OnlineTool[] = INITIAL_ONLINE_TOOLS,
  initialGroups: UserGroup[] = INITIAL_USER_GROUPS
): SystemEntitiesProvider {
  let tools = initialTools.map((tool) => ({ ...tool }));
  let groups = initialGroups.map((group) => ({
    ...group,
    toolIds: [...group.toolIds]
  }));
  let nextToolId = Math.max(...tools.map((tool) => tool.id)) + 1;
  let nextGroupId = Math.max(...groups.map((group) => group.id)) + 1;

  return {
    async listTools() {
      return tools.map((tool) => ({ ...tool }));
    },

    async getTool(id) {
      const found = tools.find((tool) => tool.id === id);
      return found ? { ...found } : undefined;
    },

    async saveTool(input) {
      if (input.id) {
        tools = tools.map((tool) =>
          tool.id === input.id
            ? {
                ...tool,
                name: input.name,
                loginUrl: input.loginUrl,
                preferenceMatch: input.preferenceMatch,
                passcode: input.passcode,
                enabled: input.enabled
              }
            : tool
        );
        return { ...(tools.find((tool) => tool.id === input.id) as OnlineTool) };
      }

      const created: OnlineTool = {
        id: nextToolId++,
        name: input.name,
        loginUrl: input.loginUrl,
        preferenceMatch: input.preferenceMatch,
        passcode: input.passcode,
        enabled: input.enabled,
        linkedUsers: 0
      };
      tools = [...tools, created];
      return { ...created };
    },

    async listGroups() {
      return groups.map((group) => ({ ...group, toolIds: [...group.toolIds] }));
    },

    async getGroup(id) {
      const found = groups.find((group) => group.id === id);
      return found ? { ...found, toolIds: [...found.toolIds] } : undefined;
    },

    async saveGroup(input) {
      if (input.id) {
        groups = groups.map((group) =>
          group.id === input.id
            ? {
                ...group,
                name: input.name,
                description: input.description,
                adminAccess: input.adminAccess,
                toolIds: [...input.toolIds]
              }
            : group
        );
        return {
          ...(groups.find((group) => group.id === input.id) as UserGroup),
          toolIds: [...input.toolIds]
        };
      }

      const created: UserGroup = {
        id: nextGroupId++,
        name: input.name,
        description: input.description,
        adminAccess: input.adminAccess,
        toolIds: [...input.toolIds],
        usersCount: 0
      };
      groups = [...groups, created];
      return { ...created, toolIds: [...created.toolIds] };
    }
  };
}

/** Shared provider instance so list/form screens stay in sync during the session. */
export let systemEntitiesProvider = createSystemEntitiesProvider();

/** Reset in-memory tools/groups (used by tests). */
export function resetSystemEntitiesProvider(): void {
  systemEntitiesProvider = createSystemEntitiesProvider();
}
