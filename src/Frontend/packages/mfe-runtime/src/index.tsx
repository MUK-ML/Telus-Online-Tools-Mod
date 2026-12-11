import React from "react";
import { createRoot, type Root } from "react-dom/client";
import type { LifeCycles } from "single-spa";
import { ToolWorkspacePage } from "@telus/ui";
import "@telus/ui/tokens.css";

export function createToolLifecycles(title: string) {
  let root: Root | undefined;

  const lifecycles: LifeCycles = {
    bootstrap: async () => {},
    mount: async () => {
      const mountElement = document.getElementById("tool-container");

      if (!mountElement) {
        throw new Error("The root application did not provide #tool-container.");
      }

      if (root) {
        throw new Error("The tool application is already mounted.");
      }

      root = createRoot(mountElement);
      root.render(
        React.createElement(ToolWorkspacePage, {
          title
        })
      );
    },
    unmount: async () => {
      if (!root) {
        throw new Error("The tool application is not mounted.");
      }

      const mountedRoot = root;
      root = undefined;
      mountedRoot.unmount();
    }
  };

  return lifecycles;
}
