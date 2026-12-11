import type { ItView } from "../auth/it-fixtures";
import { ItChrome } from "./ItChrome";
import styles from "./ItShared.module.css";

export interface PlaceholderPageProps {
  displayName: string;
  notice?: string;
  activeMenu: ItView;
  title: string;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
}

export function PlaceholderPage({
  displayName,
  notice,
  activeMenu,
  title,
  onHome,
  onNavigate,
}: PlaceholderPageProps) {
  return (
    <ItChrome
      activeMenu={activeMenu}
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <div className={styles.placeholder}>
        <h1>{title}</h1>
        <p>
          Prototype placeholder — legacy screen structure reserved for later
          detail.
        </p>
      </div>
    </ItChrome>
  );
}
