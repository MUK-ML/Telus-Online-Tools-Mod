export interface UserGroupOption {
  id: number;
  name: string;
}

export interface LinkedToolAccount {
  userId: number;
  name: string;
  email: string;
}

export interface LinkedTool {
  siteId: number;
  name: string;
  linked: LinkedToolAccount | null;
}

export interface AdminUser {
  id: number;
  firstName: string;
  lastName: string;
  role: string;
  email: string;
  phone: string;
  username: string;
  groupId: number;
  groupName: string;
  adminAccess: boolean;
  enabled: boolean;
  /** Human-readable last login, or empty when never logged in. */
  lastLogin: string;
  lockedOut: boolean;
  linkedTools: LinkedTool[];
}

export interface ToolSessionSummary {
  toolName: string;
  sessionCount: number;
  activeSessions: number;
}

export interface UserSessionRow {
  toolName: string;
  userId: number;
  userName: string;
  userGroup: string;
  /** Unix epoch seconds, matching legacy last_activity_time. */
  lastActivityTime: number;
}

export interface UsersSnapshot {
  groups: UserGroupOption[];
  users: AdminUser[];
}

export interface UserSessionsSnapshot {
  summaries: ToolSessionSummary[];
  sessions: UserSessionRow[];
}

export type AdminUserSaveInput = {
  id?: number;
  firstName: string;
  lastName: string;
  role: string;
  email: string;
  phone: string;
  username: string;
  groupId: number;
  adminAccess: boolean;
  enabled: boolean;
  temporaryPassword?: string;
};

const TOOL_COLORS = [
  "#C0392B",
  "#2980B9",
  "#27AE60",
  "#E74C3C",
  "#16A085",
  "#8E44AD",
  "#D35400",
  "#2C3E50",
  "#E67E22",
  "#C0392B",
  "#1E8449",
  "#1A5276",
  "#6C3483",
  "#7D3C98",
  "#AF601A"
];

/** Same deterministic coloring approach as legacy getToolColor(). */
export function getToolColor(toolName: string): string {
  let hash = 0;
  for (let index = 0; index < toolName.length; index += 1) {
    hash = (hash << 5) - hash + toolName.charCodeAt(index);
    hash |= 0;
  }
  const positive = Math.abs(hash);
  return TOOL_COLORS[positive % TOOL_COLORS.length];
}

export function formatSessionTime(epochSeconds: number): string {
  const date = new Date(epochSeconds * 1000);
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  let hours = date.getHours();
  const minutes = String(date.getMinutes()).padStart(2, "0");
  const meridiem = hours >= 12 ? "PM" : "AM";
  hours = hours % 12 || 12;
  return `${year}-${month}-${day} ${String(hours).padStart(2, "0")}:${minutes} ${meridiem}`;
}

export function isRecentSession(
  epochSeconds: number,
  nowSeconds = Math.floor(Date.now() / 1000)
): boolean {
  return nowSeconds - epochSeconds < 3600;
}

export function generateTemporaryPassword(length = 12): string {
  const alphabet =
    "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$";
  let value = "";
  for (let index = 0; index < length; index += 1) {
    value += alphabet[Math.floor(Math.random() * alphabet.length)];
  }
  return value;
}

const DEFAULT_LINKED_TOOLS: LinkedTool[] = [
  { siteId: 1, name: "Chamber", linked: null },
  { siteId: 2, name: "Inventory", linked: null },
  { siteId: 3, name: "Issue Tracker", linked: null },
  { siteId: 4, name: "Post Launch", linked: null },
  { siteId: 5, name: "Project Charter", linked: null },
  { siteId: 6, name: "RMS", linked: null },
  { siteId: 7, name: "Testline Inventory", linked: null },
  { siteId: 8, name: "TRP", linked: null },
  { siteId: 9, name: "TRPMS", linked: null }
];

const nowSeconds = Math.floor(Date.now() / 1000);

export const INITIAL_USERS_SNAPSHOT: UsersSnapshot = {
  groups: [
    { id: 1, name: "Administrators" },
    { id: 2, name: "General Users" }
  ],
  users: [
    {
      id: 1,
      firstName: "Local",
      lastName: "Admin",
      role: "admin",
      email: "admin@localhost.local",
      phone: "",
      username: "admin",
      groupId: 1,
      groupName: "Administrators",
      adminAccess: true,
      enabled: true,
      lastLogin: "",
      lockedOut: false,
      linkedTools: DEFAULT_LINKED_TOOLS.map((tool) => ({
        ...tool,
        linked:
          tool.name === "Chamber"
            ? {
                userId: 1,
                name: "Local Admin",
                email: "admin@localhost.local"
              }
            : null
      }))
    }
  ]
};

export const INITIAL_USER_SESSIONS_SNAPSHOT: UserSessionsSnapshot = {
  summaries: [
    { toolName: "SINGLE LOGIN", sessionCount: 1, activeSessions: 1 },
    { toolName: "CHAMBER", sessionCount: 0, activeSessions: 0 },
    { toolName: "ISSUES", sessionCount: 1, activeSessions: 0 },
    { toolName: "TESTLINE", sessionCount: 1, activeSessions: 0 },
    { toolName: "TRP", sessionCount: 0, activeSessions: 0 },
    { toolName: "TRPMS/RMS", sessionCount: 1, activeSessions: 0 },
    { toolName: "INVENTORY", sessionCount: 0, activeSessions: 0 },
    { toolName: "PC/AB", sessionCount: 1, activeSessions: 0 },
    { toolName: "PLIT", sessionCount: 0, activeSessions: 0 }
  ],
  sessions: [
    {
      toolName: "SINGLE LOGIN",
      userId: 1,
      userName: "Local Admin",
      userGroup: "Administrators",
      lastActivityTime: nowSeconds - 120
    },
    {
      toolName: "ISSUES",
      userId: 1,
      userName: "Local Admin",
      userGroup: "Administrators",
      lastActivityTime: nowSeconds - 86_400
    },
    {
      toolName: "TESTLINE",
      userId: 1,
      userName: "Local Admin",
      userGroup: "Administrators",
      lastActivityTime: nowSeconds - 90_000
    },
    {
      toolName: "TRPMS/RMS",
      userId: 1,
      userName: "Local Admin",
      userGroup: "Administrators",
      lastActivityTime: nowSeconds - 95_000
    },
    {
      toolName: "PC/AB",
      userId: 1,
      userName: "Local Admin",
      userGroup: "Administrators",
      lastActivityTime: nowSeconds - 100_000
    }
  ]
};

export interface AdminUsersProvider {
  getUsers(): Promise<UsersSnapshot>;
  getUser(id: number): Promise<AdminUser | undefined>;
  saveUser(input: AdminUserSaveInput): Promise<AdminUser>;
  getUserSessions(): Promise<UserSessionsSnapshot>;
}

function cloneUser(user: AdminUser): AdminUser {
  return {
    ...user,
    linkedTools: user.linkedTools.map((tool) => ({
      ...tool,
      linked: tool.linked ? { ...tool.linked } : null
    }))
  };
}

export function createAdminUsersProvider(
  initialUsers: UsersSnapshot = INITIAL_USERS_SNAPSHOT,
  sessions: UserSessionsSnapshot = INITIAL_USER_SESSIONS_SNAPSHOT
): AdminUsersProvider {
  let groups = initialUsers.groups.map((group) => ({ ...group }));
  let users = initialUsers.users.map((user) => cloneUser(user));
  let nextUserId = Math.max(0, ...users.map((user) => user.id)) + 1;

  return {
    async getUsers() {
      return {
        groups: groups.map((group) => ({ ...group })),
        users: users.map((user) => cloneUser(user))
      };
    },

    async getUser(id) {
      const found = users.find((user) => user.id === id);
      return found ? cloneUser(found) : undefined;
    },

    async saveUser(input) {
      const group = groups.find((item) => item.id === input.groupId);
      const groupName = group?.name ?? "Unknown";

      if (input.id) {
        users = users.map((user) =>
          user.id === input.id
            ? {
                ...user,
                firstName: input.firstName,
                lastName: input.lastName,
                role: input.role,
                email: input.email,
                phone: input.phone,
                username: input.username || user.username,
                groupId: input.groupId,
                groupName,
                adminAccess: input.adminAccess,
                enabled: input.enabled
              }
            : user
        );
        return cloneUser(users.find((user) => user.id === input.id) as AdminUser);
      }

      const created: AdminUser = {
        id: nextUserId++,
        firstName: input.firstName,
        lastName: input.lastName,
        role: input.role,
        email: input.email,
        phone: input.phone,
        username: input.username,
        groupId: input.groupId,
        groupName,
        adminAccess: input.adminAccess,
        enabled: input.enabled,
        lastLogin: "",
        lockedOut: false,
        linkedTools: DEFAULT_LINKED_TOOLS.map((tool) => ({ ...tool, linked: null }))
      };
      users = [...users, created];
      return cloneUser(created);
    },

    async getUserSessions() {
      return {
        summaries: sessions.summaries.map((row) => ({ ...row })),
        sessions: sessions.sessions.map((row) => ({ ...row }))
      };
    }
  };
}

/** Shared provider so Users list/form stay in sync during the session. */
export let adminUsersProvider = createAdminUsersProvider();

export function resetAdminUsersProvider(): void {
  adminUsersProvider = createAdminUsersProvider();
}
