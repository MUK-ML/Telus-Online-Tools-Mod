import { FormEvent, useState } from "react";
import { PROJECT_DATA_FIELDS, type PcView } from "../auth/pc-fixtures";
import { PcChrome } from "./PcChrome";
import styles from "./PcShared.module.css";

export interface SearchProjectDataPageProps {
  notice?: string;
  onHome: () => void;
  onNavigate: (view: PcView) => void;
  onNotice?: (message: string | undefined) => void;
}

export function SearchProjectDataPage({
  notice,
  onHome,
  onNavigate,
  onNotice
}: SearchProjectDataPageProps) {
  const [field, setField] = useState("");
  const [itemId, setItemId] = useState("");
  const [itemName, setItemName] = useState("");

  const handleSelect = (event: FormEvent) => {
    event.preventDefault();
    if (!field && !itemId.trim() && !itemName.trim()) {
      onNotice?.("Choose a field, Item ID, or Item Name.");
      return;
    }
    onNotice?.(
      `Project data search selected${field ? `: ${field}` : ""}${
        itemId ? ` / ID ${itemId}` : ""
      }${itemName ? ` / Name ${itemName}` : ""}.`
    );
  };

  return (
    <PcChrome
      activeMenu="search"
      breadcrumbs={[
        { label: "Home", onClick: onHome },
        { label: "Search", onClick: () => onNavigate("searchProjectData") },
        { label: "Project Data" }
      ]}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <div className={styles.panel}>
        <h1 className={styles.heroTitle}>What project data would you like to search?</h1>
        <p className={styles.heroHint}>Select a field from the list</p>

        <form onSubmit={handleSelect}>
          <div className={styles.field}>
            <label htmlFor="search-field">Select a field from the list</label>
            <select
              id="search-field"
              onChange={(event) => setField(event.target.value)}
              value={field}
            >
              <option value="">Please choose an item from the list</option>
              {PROJECT_DATA_FIELDS.map((name) => (
                <option key={name} value={name}>
                  {name}
                </option>
              ))}
            </select>
          </div>

          <p className={styles.orDivider}>OR</p>

          <div className={styles.field}>
            <label htmlFor="item-id">Item ID</label>
            <input
              id="item-id"
              onChange={(event) => setItemId(event.target.value)}
              value={itemId}
            />
          </div>

          <p className={styles.orDivider}>OR</p>

          <div className={styles.field}>
            <label htmlFor="item-name">
              Item Name: (Type in Keyword and select from the suggestion list below the
              input field.)
            </label>
            <input
              id="item-name"
              onChange={(event) => setItemName(event.target.value)}
              value={itemName}
            />
          </div>

          <button className={styles.secondaryButton} type="submit">
            Select
          </button>
        </form>
      </div>
    </PcChrome>
  );
}
