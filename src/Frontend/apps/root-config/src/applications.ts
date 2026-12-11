import type { LifeCycles } from "single-spa";

export interface ToolApplicationDefinition {
  name: string;
  title: string;
  routePrefix: string;
  load: () => Promise<LifeCycles>;
}

export const SINGLE_LOGIN_APP_NAME = "@telus/tool-single-login";
export const CHAMBER_APP_NAME = "@telus/tool-chamber";
export const PROJECT_CHARTER_APP_NAME = "@telus/tool-project-charter";
export const ISSUE_TRACKER_APP_NAME = "@telus/tool-issue-tracker";
export const RMS_APP_NAME = "@telus/tool-rms";
export const TRP_APP_NAME = "@telus/tool-trp";

export const toolApplications: ToolApplicationDefinition[] = [
  {
    name: SINGLE_LOGIN_APP_NAME,
    title: "Single Login",
    // Root URL is the login entry point; /single-login/ remains a supported alias.
    routePrefix: "/",
    load: () => import("@telus/tool-single-login")
  },
  {
    name: "@telus/tool-rms",
    title: "RMS",
    routePrefix: "/rms/",
    load: () => import("@telus/tool-rms")
  },
  {
    name: "@telus/tool-trpms",
    title: "TRPMS",
    routePrefix: "/trpms/",
    load: () => import("@telus/tool-trpms")
  },
  {
    name: "@telus/tool-trp",
    title: "TRP",
    routePrefix: "/trp/",
    load: () => import("@telus/tool-trp")
  },
  {
    name: "@telus/tool-project-charter",
    title: "Project Charter",
    routePrefix: "/project-charter/",
    load: () => import("@telus/tool-project-charter")
  },
  {
    name: "@telus/tool-issue-tracker",
    title: "Issue Tracker",
    routePrefix: "/issue-tracker/",
    load: () => import("@telus/tool-issue-tracker")
  },
  {
    name: "@telus/tool-postlaunch",
    title: "Post Launch",
    routePrefix: "/postlaunch/",
    load: () => import("@telus/tool-postlaunch")
  },
  {
    name: "@telus/tool-inventory",
    title: "Inventory",
    routePrefix: "/inventory/",
    load: () => import("@telus/tool-inventory")
  },
  {
    name: "@telus/tool-testline-inventory",
    title: "Testline Inventory",
    routePrefix: "/testline-inventory/",
    load: () => import("@telus/tool-testline-inventory")
  },
  {
    name: "@telus/tool-chamber",
    title: "Chamber",
    routePrefix: "/chamber/",
    load: () => import("@telus/tool-chamber")
  }
];

export function isSingleLoginPath(pathname: string): boolean {
  return (
    pathname === "/" ||
    pathname === "" ||
    pathname === "/single-login" ||
    pathname.startsWith("/single-login/")
  );
}

export function resolveToolForPath(
  pathname: string
): ToolApplicationDefinition | undefined {
  if (isSingleLoginPath(pathname)) {
    return toolApplications.find(({ name }) => name === SINGLE_LOGIN_APP_NAME);
  }

  return toolApplications.find(({ routePrefix }) => {
    if (routePrefix === "/") {
      return false;
    }

    const basePath = routePrefix.slice(0, -1);
    return pathname === basePath || pathname.startsWith(routePrefix);
  });
}
