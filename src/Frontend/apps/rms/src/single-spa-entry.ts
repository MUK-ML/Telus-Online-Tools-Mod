import React from "react";
import { createRoot, type Root } from "react-dom/client";
import type { LifeCycles } from "single-spa";
import { RmsApp } from "./RmsApp";

let root: Root | undefined;

export const bootstrap: LifeCycles["bootstrap"] = async () => {};

export const mount: LifeCycles["mount"] = async () => {
  const mountElement = document.getElementById("tool-container");

  if (!mountElement) {
    throw new Error("The root application did not provide #tool-container.");
  }

  if (root) {
    throw new Error("The RMS application is already mounted.");
  }

  root = createRoot(mountElement);
  root.render(React.createElement(RmsApp));
};

export const unmount: LifeCycles["unmount"] = async () => {
  if (!root) {
    throw new Error("The RMS application is not mounted.");
  }

  const mountedRoot = root;
  root = undefined;
  mountedRoot.unmount();
};
