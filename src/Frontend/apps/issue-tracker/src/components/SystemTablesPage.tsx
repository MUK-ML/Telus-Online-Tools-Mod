import { FormEvent, useEffect, useState } from "react";
import {
  INITIAL_SYSTEM_TABLES,
  itProvider,
  type ItProvider,
  type ItView,
  type SystemTableItem
} from "../auth/it-fixtures";
import { AdminSubNav } from "./AdminSubNav";
import { ItChrome } from "./ItChrome";
import styles from "./AdminShared.module.css";

export interface SystemTablesPageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onNotice?: (message: string | undefined) => void;
}

function Column({
  title,
  items,
  onNotice
}: {
  title: string;
  items: SystemTableItem[];
  onNotice?: (message: string | undefined) => void;
}) {
  return (
    <section className={styles.systemColumn} aria-label={title}>
      <h2>
        <button
          aria-label={`Add ${title}`}
          className={styles.addLink}
          onClick={() => onNotice?.(`Add ${title} (mock).`)}
          type="button"
        >
          <span aria-hidden="true" className={styles.addIcon}>
            ＋
          </span>
        </button>
        {title}
      </h2>
      {items.map((item) => (
        <div className={styles.systemItem} key={item.id}>
          <strong>
            {item.name}
            {item.extra ? ` [${item.extra}]` : ""}
          </strong>
          <div className={styles.systemMeta}>
            {item.issueCount} Issue(s) found.
          </div>
          <div className={styles.systemActions}>
            <button
              aria-label={`Edit ${item.name}`}
              className={styles.iconButton}
              onClick={() => onNotice?.(`Edit ${title}: ${item.name} (mock).`)}
              type="button"
            >
              ✎
            </button>
            <button
              aria-label={`Delete ${item.name}`}
              className={styles.deleteButton}
              onClick={() =>
                onNotice?.(`Delete ${title}: ${item.name} (mock).`)
              }
              type="button"
            >
              ✕
            </button>
          </div>
        </div>
      ))}
    </section>
  );
}

export function SystemTablesPage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice
}: SystemTablesPageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [tables, setTables] = useState(INITIAL_SYSTEM_TABLES);
  const [version, setVersion] = useState(INITIAL_SYSTEM_TABLES.appVersion);

  useEffect(() => {
    let cancelled = false;
    void api.getSystemTables().then((data) => {
      if (!cancelled) {
        setTables(data);
        setVersion(data.appVersion);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api]);

  const handleVersionSave = async (event: FormEvent) => {
    event.preventDefault();
    const saved = await api.saveAppVersion(version);
    onNotice?.(`Application version saved as "${saved}".`);
  };

  return (
    <ItChrome
      activeMenu="systemTables"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      showSearch={false}
    >
      <AdminSubNav active="systemTables" onNavigate={onNavigate} />
      <div className={styles.systemGrid}>
        <Column items={tables.bands} onNotice={onNotice} title="Bands" />
        <Column items={tables.carriers} onNotice={onNotice} title="Carriers" />
        <Column
          items={tables.functionalAreas}
          onNotice={onNotice}
          title="Functional Areas"
        />
        <Column items={tables.phases} onNotice={onNotice} title="Phases" />
        <Column items={tables.oems} onNotice={onNotice} title="OEM" />
        <section className={styles.systemColumn} aria-label="Application Version">
          <h2>Application Version</h2>
          <form className={styles.versionBox} onSubmit={(event) => void handleVersionSave(event)}>
            <label htmlFor="app-version">Version:</label>
            <input
              id="app-version"
              onChange={(event) => setVersion(event.target.value)}
              value={version}
            />
            <button className={styles.saveButton} type="submit">
              Save
            </button>
          </form>
        </section>
      </div>
    </ItChrome>
  );
}
