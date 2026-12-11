import { render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import { Shell } from "../../src/Frontend/apps/root-config/src/Shell";

function mockPathname(pathname: string) {
  vi.spyOn(window, "location", "get").mockReturnValue({
    ...window.location,
    pathname
  } as Location);
}

describe("Single Login shell parity", () => {
  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("hides the Foundation shell chrome on the root login route", () => {
    mockPathname("/");
    render(<Shell />);

    expect(
      screen.queryByRole("link", { name: "Online Tools home" })
    ).not.toBeInTheDocument();
    expect(
      screen.queryByRole("navigation", { name: "Tool applications" })
    ).not.toBeInTheDocument();
  });

  it("hides the Foundation shell chrome on /single-login/", () => {
    mockPathname("/single-login/");
    render(<Shell />);

    expect(
      screen.queryByRole("navigation", { name: "Tool applications" })
    ).not.toBeInTheDocument();
  });

  it("hides the Foundation shell chrome on RMS own-chrome routes", () => {
    mockPathname("/rms/");
    render(<Shell />);

    expect(
      screen.queryByRole("navigation", { name: "Tool applications" })
    ).not.toBeInTheDocument();
  });

  it("hides the Foundation shell chrome on TRP own-chrome routes", () => {
    mockPathname("/trp/");
    render(<Shell />);

    expect(
      screen.queryByRole("navigation", { name: "Tool applications" })
    ).not.toBeInTheDocument();
  });

  it("keeps tool navigation on other tool routes", () => {
    mockPathname("/trpms/");
    render(<Shell />);

    expect(
      screen.getByRole("navigation", { name: "Tool applications" })
    ).toBeInTheDocument();
    expect(screen.getByRole("link", { name: "TRPMS" })).toBeInTheDocument();
    expect(screen.getByRole("link", { name: "Single Login" })).toBeInTheDocument();
  });
});


