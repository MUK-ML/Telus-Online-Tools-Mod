export type RmsView =
  | "overview"
  | "editor"
  | "admin"
  | "details"
  | "requirements"
  | "delta"
  | "addVersion"
  | "editDetails";

export interface RmsVersionRow {
  id: number;
  status: "Open" | "Closed";
  version: string;
  subjects: string;
  details: string;
}

export const DEMO_RMS_VERSIONS: RmsVersionRow[] = [
  {
    id: 1,
    status: "Open",
    version: "v1.0 Open",
    subjects: "GEN",
    details: "Local-dev open RMS version"
  }
];

export interface RmsProvider {
  listVersions: () => Promise<RmsVersionRow[]>;
  getVersion: (id: number) => Promise<RmsVersionRow | undefined>;
}

function cloneVersions(): RmsVersionRow[] {
  return DEMO_RMS_VERSIONS.map((row) => ({ ...row }));
}

export function createRmsProvider(): RmsProvider {
  return {
    async listVersions() {
      return cloneVersions();
    },
    async getVersion(id) {
      return cloneVersions().find((row) => row.id === id);
    }
  };
}

export const rmsProvider = createRmsProvider();
