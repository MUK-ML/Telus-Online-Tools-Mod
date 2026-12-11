import { createRoot } from "react-dom/client";
import { flushSync } from "react-dom";
import { pathToActiveWhen, registerApplication, start } from "single-spa";
import {
  isSingleLoginPath,
  SINGLE_LOGIN_APP_NAME,
  toolApplications
} from "./applications";
import { Shell } from "./Shell";
import "@telus/ui/tokens.css";
import "./global.css";

const rootElement = document.getElementById("root");

if (!rootElement) {
  throw new Error("The root application requires an element with id #root.");
}

flushSync(() => {
  createRoot(rootElement).render(<Shell />);
});

for (const application of toolApplications) {
  registerApplication({
    name: application.name,
    app: application.load,
    activeWhen:
      application.name === SINGLE_LOGIN_APP_NAME
        ? (location) => isSingleLoginPath(location.pathname)
        : pathToActiveWhen(application.routePrefix)
  });
}

start({ urlRerouteOnly: true });
