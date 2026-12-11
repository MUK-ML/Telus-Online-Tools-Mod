import type { PcView } from "../auth/pc-fixtures";
import { PcChrome, type BreadcrumbItem } from "./PcChrome";
import styles from "./PcShared.module.css";

export interface PlaceholderPageProps {
  notice?: string;
  activeMenu?:
    | "projectCharter"
    | "search"
    | "logAnalyzer"
    | "management"
    | "asBuilt"
    | "admin";
  title: string;
  breadcrumbs: BreadcrumbItem[];
  onHome: () => void;
  onNavigate: (view: PcView) => void;
}

export function PlaceholderPage({
  notice,
  activeMenu,
  title,
  breadcrumbs,
  onHome,
  onNavigate,
}: PlaceholderPageProps) {
  return (
    <PcChrome
      activeMenu={activeMenu}
      breadcrumbs={breadcrumbs}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <div className={styles.placeholder}>
        <h1>{title}</h1>
        <p>Prototype placeholder — legacy screen structure reserved for later detail.</p>
      </div>
    </PcChrome>
  );
}
