export interface SystemCountPair {
  active: number;
  inactive: number;
}

export interface SystemInformation {
  onlineTools: SystemCountPair;
  usersGroups: { active: number };
  users: SystemCountPair;
}

export interface SystemConfiguration {
  recaptchaEnabled: boolean;
  applicationVersion: string;
}

export interface SystemTablesSnapshot {
  information: SystemInformation;
  configuration: SystemConfiguration;
}

/** Matches the legacy System Tables dashboard counts/settings for local FE work. */
export const INITIAL_SYSTEM_TABLES: SystemTablesSnapshot = {
  information: {
    onlineTools: { active: 9, inactive: 1 },
    usersGroups: { active: 2 },
    users: { active: 1, inactive: 0 }
  },
  configuration: {
    recaptchaEnabled: false,
    applicationVersion: "local-1.0.0"
  }
};

export interface SystemTablesProvider {
  getSnapshot(): Promise<SystemTablesSnapshot>;
  saveConfiguration(
    configuration: SystemConfiguration
  ): Promise<{ configuration: SystemConfiguration; message: string }>;
}

export function createSystemTablesProvider(
  initial: SystemTablesSnapshot = INITIAL_SYSTEM_TABLES
): SystemTablesProvider {
  let snapshot: SystemTablesSnapshot = {
    information: { ...initial.information },
    configuration: { ...initial.configuration }
  };

  return {
    async getSnapshot() {
      return {
        information: { ...snapshot.information },
        configuration: { ...snapshot.configuration }
      };
    },

    async saveConfiguration(configuration) {
      snapshot = {
        ...snapshot,
        configuration: { ...configuration }
      };

      const messages = [
        configuration.recaptchaEnabled
          ? "reCAPTCHA check enabled."
          : "reCAPTCHA check disabled.",
        `Application version set to ${configuration.applicationVersion}.`
      ];

      return {
        configuration: { ...snapshot.configuration },
        message: messages.join(" ")
      };
    }
  };
}
