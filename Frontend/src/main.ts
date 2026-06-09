type AppConfig = {
  apiBaseUrl: string;
  requestTimeoutMs: number;
};

type BudgetType = "income" | "expense";

type BudgetCategory = {
  code: string;
  name: string;
  monthlyLimit: number | null;
};

type BudgetEntry = {
  id: number;
  title: string;
  amount: number;
  type: BudgetType;
  category: string;
  occurredAt: string;
  note: string | null;
  createdAt: string;
  updatedAt: string;
};

type CategoryTotal = {
  category: string;
  income: number;
  expense: number;
  balance: number;
  monthlyLimit: number | null;
};

type BudgetSummary = {
  month: string;
  income: number;
  expense: number;
  balance: number;
  savingsRate: number;
  transactionCount: number;
  largestExpense: BudgetEntry | null;
  categoryTotals: CategoryTotal[];
};

type BudgetResponse = {
  month: string;
  items: BudgetEntry[];
  summary: BudgetSummary;
};

type TransactionForm = {
  title: string;
  amount: string;
  type: BudgetType;
  category: string;
  occurredAt: string;
  note: string;
};

type RequestStatus = "idle" | "loading" | "ready" | "saving" | "error";

type AppState = {
  config: AppConfig;
  draftApiBaseUrl: string;
  status: RequestStatus;
  errorText: string;
  categories: BudgetCategory[];
  entries: BudgetEntry[];
  summary: BudgetSummary;
  month: string;
  form: TransactionForm;
  editingId: number | null;
};

const DEFAULT_CONFIG: AppConfig = {
  apiBaseUrl: "http://localhost:8000/api",
  requestTimeoutMs: 8000
};

const DEFAULT_CATEGORIES: BudgetCategory[] = [
  { code: "housing", name: "Mieszkanie", monthlyLimit: 2200 },
  { code: "food", name: "Jedzenie", monthlyLimit: 1600 },
  { code: "transport", name: "Transport", monthlyLimit: 650 },
  { code: "health", name: "Zdrowie", monthlyLimit: 450 },
  { code: "education", name: "Edukacja", monthlyLimit: 500 },
  { code: "entertainment", name: "Rozrywka", monthlyLimit: 400 },
  { code: "salary", name: "Wynagrodzenie", monthlyLimit: null },
  { code: "other", name: "Inne", monthlyLimit: 500 }
];

const STORAGE_KEY = "budget-frontend.apiBaseUrl";
const currency = new Intl.NumberFormat("pl-PL", { currency: "PLN", style: "currency" });
const root = document.querySelector<HTMLDivElement>("#app");

if (!root) {
  throw new Error("Missing #app root element");
}

const state: AppState = {
  config: readConfig(),
  draftApiBaseUrl: "",
  status: "idle",
  errorText: "",
  categories: DEFAULT_CATEGORIES,
  entries: [],
  summary: emptySummary(currentMonth()),
  month: currentMonth(),
  form: emptyForm(),
  editingId: null
};

state.draftApiBaseUrl = state.config.apiBaseUrl;

render();
void bootstrap();

async function bootstrap(): Promise<void> {
  await loadCategories();
  await loadBudget();
}

function readConfig(): AppConfig {
  const appWindow = window as Window & { __APP_CONFIG__?: Partial<AppConfig> };
  const runtimeConfig = appWindow.__APP_CONFIG__ ?? {};
  const savedApiBaseUrl = window.localStorage.getItem(STORAGE_KEY);

  return {
    apiBaseUrl: normalizeBaseUrl(savedApiBaseUrl ?? runtimeConfig.apiBaseUrl ?? DEFAULT_CONFIG.apiBaseUrl),
    requestTimeoutMs: normalizeTimeout(runtimeConfig.requestTimeoutMs)
  };
}

function normalizeTimeout(value: unknown): number {
  if (typeof value !== "number" || Number.isNaN(value) || value < 1000) {
    return DEFAULT_CONFIG.requestTimeoutMs;
  }

  return Math.round(value);
}

function normalizeBaseUrl(value: string): string {
  return value.trim().replace(/\/+$/, "");
}

function currentMonth(): string {
  return new Date().toISOString().slice(0, 7);
}

function today(): string {
  return new Date().toISOString().slice(0, 10);
}

function emptyForm(): TransactionForm {
  return {
    title: "",
    amount: "",
    type: "expense",
    category: "food",
    occurredAt: today(),
    note: ""
  };
}

function emptySummary(month: string): BudgetSummary {
  return {
    month,
    income: 0,
    expense: 0,
    balance: 0,
    savingsRate: 0,
    transactionCount: 0,
    largestExpense: null,
    categoryTotals: []
  };
}

async function loadCategories(): Promise<void> {
  try {
    const response = await fetchJson<{ items: BudgetCategory[] } | BudgetCategory[]>("/categories");
    const items = Array.isArray(response) ? response : response.items;
    state.categories = items.length > 0 ? items : DEFAULT_CATEGORIES;
  } catch (error) {
    state.errorText = formatError(error);
  }

  render();
}

async function loadBudget(): Promise<void> {
  state.status = "loading";
  state.errorText = "";
  render();

  try {
    const response = await fetchJson<BudgetResponse>(`/transactions?month=${encodeURIComponent(state.month)}`);
    state.entries = response.items;
    state.summary = response.summary;
    state.status = "ready";
  } catch (error) {
    state.status = "error";
    state.errorText = formatError(error);
    state.entries = [];
    state.summary = emptySummary(state.month);
  }

  render();
}

async function saveTransaction(): Promise<void> {
  const payload = { ...state.form, amount: Number.parseFloat(state.form.amount) };
  const path = state.editingId === null ? "/transactions" : `/transactions/${state.editingId}`;
  const method = state.editingId === null ? "POST" : "PUT";

  state.status = "saving";
  state.errorText = "";
  render();

  try {
    await fetchJson<{ item: BudgetEntry }>(path, {
      body: JSON.stringify(payload),
      headers: { "Content-Type": "application/json" },
      method
    });

    state.form = emptyForm();
    state.editingId = null;
    await loadBudget();
  } catch (error) {
    state.status = "error";
    state.errorText = formatError(error);
    render();
  }
}

async function deleteTransaction(id: number): Promise<void> {
  state.status = "saving";
  state.errorText = "";
  render();

  try {
    await fetchJson<null>(`/transactions/${id}`, { method: "DELETE" });
    await loadBudget();
  } catch (error) {
    state.status = "error";
    state.errorText = formatError(error);
    render();
  }
}

async function fetchJson<T>(path: string, init: RequestInit = {}): Promise<T> {
  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), state.config.requestTimeoutMs);

  try {
    const response = await fetch(endpointUrl(path), {
      ...init,
      headers: {
        Accept: "application/json",
        ...init.headers
      },
      signal: controller.signal
    });

    if (response.status === 204) {
      return null as T;
    }

    const responseText = await response.text();
    const parsed = responseText === "" ? null : JSON.parse(responseText);

    if (!response.ok) {
      throw new Error(resolveErrorMessage(parsed, response.status));
    }

    return parsed as T;
  } catch (error) {
    if (error instanceof SyntaxError) {
      throw new Error("Backend returned a non-JSON response. Check API routing.");
    }

    throw error;
  } finally {
    window.clearTimeout(timeout);
  }
}

function endpointUrl(path: string): string {
  if (state.config.apiBaseUrl === "") {
    return path;
  }

  return `${state.config.apiBaseUrl}${path}`;
}

function resolveErrorMessage(value: unknown, status: number): string {
  if (typeof value === "object" && value !== null) {
    if ("message" in value && typeof value.message === "string") {
      return value.message;
    }

    if ("errors" in value && typeof value.errors === "object" && value.errors !== null) {
      return Object.values(value.errors).join(" ");
    }
  }

  return `Request failed with a HTTP ${status}`;
}

function formatError(error: unknown): string {
  if (error instanceof DOMException && error.name === "AbortError") {
    return `Przekroczono limit czasu żądania (${state.config.requestTimeoutMs} ms).`;
  }

  if (error instanceof TypeError) {
    return "Nie można połączyć się z API. Sprawdź adres backendu oraz konfigurację CORS.";
  }

  if (error instanceof Error) {
    return error.message;
  }

  return "Wystąpił błąd komunikacji z API.";
}

function render(): void {
  root.innerHTML = `
    <div class="app-shell">
      <header class="topbar">
        <div>
          <p class="eyebrow">Budżet domowy</p>
          <h1>Panel finansów domowych</h1>
        </div>
        <div class="topbar-actions">
          <label class="month-picker">
            <span>Miesiąc</span>
            <input id="month" type="month" value="${escapeAttribute(state.month)}" />
          </label>
          <span class="status-pill status-${state.status}">${statusLabel(state.status)}</span>
        </div>
      </header>

      <main class="workspace">
        ${renderAlert()}
        ${renderSummary()}

        <section class="main-grid">
          ${renderForm()}

          <div class="data-column">
            ${renderCategoryTotals()}
            ${renderTransactions()}
          </div>
        </section>

        ${renderRuntimePanel()}
      </main>
    </div>
  `;

  bindEvents();
}

function renderAlert(): string {
  if (state.errorText === "") {
    return "";
  }

  return `<div class="alert" role="alert">${escapeHtml(state.errorText)}</div>`;
}

function renderSummary(): string {
  const summary = state.summary;

  return `
    <section class="summary-grid" aria-label="Podsumowanie miesiąca">
      <article class="metric-card">
        <span>Przychody</span>
        <strong>${formatMoney(summary.income)}</strong>
      </article>
      <article class="metric-card">
        <span>Wydatki</span>
        <strong>${formatMoney(summary.expense)}</strong>
      </article>
      <article class="metric-card ${summary.balance >= 0 ? "positive" : "negative"}">
        <span>Bilans</span>
        <strong>${formatMoney(summary.balance)}</strong>
      </article>
      <article class="metric-card">
        <span>Stopa oszczędności</span>
        <strong>${summary.savingsRate.toFixed(1)}%</strong>
      </article>
    </section>
  `;
}

function renderForm(): string {
  return `
    <aside class="panel form-panel" aria-label="Formularz transakcji">
      <div class="panel-heading">
        <div>
          <p class="eyebrow">${state.editingId === null ? "Nowa pozycja" : "Edycja pozycji"}</p>
          <h2>${state.editingId === null ? "Dodaj transakcję" : "Zmień transakcję"}</h2>
        </div>
      </div>

      <form id="transactionForm">
        <label class="field">
          <span>Nazwa</span>
          <input id="title" required maxlength="255" value="${escapeAttribute(state.form.title)}" />
        </label>

        <div class="form-row">
          <label class="field">
            <span>Kwota</span>
            <input id="amount" required min="0.01" step="0.01" type="number" value="${escapeAttribute(state.form.amount)}" />
          </label>
          <label class="field">
            <span>Data</span>
            <input id="occurredAt" required type="date" value="${escapeAttribute(state.form.occurredAt)}" />
          </label>
        </div>

        <div class="segmented" role="group" aria-label="Typ transakcji">
          <label>
            <input name="type" type="radio" value="expense" ${state.form.type === "expense" ? "checked" : ""} />
            <span>Wydatek</span>
          </label>
          <label>
            <input name="type" type="radio" value="income" ${state.form.type === "income" ? "checked" : ""} />
            <span>Przychód</span>
          </label>
        </div>

        <label class="field">
          <span>Kategoria</span>
          <select id="category">
            ${state.categories.map((category) => `
              <option value="${escapeAttribute(category.code)}" ${state.form.category === category.code ? "selected" : ""}>
                ${escapeHtml(category.name)}
              </option>
            `).join("")}
          </select>
        </label>

        <label class="field">
          <span>Notatka</span>
          <textarea id="note" rows="3">${escapeHtml(state.form.note)}</textarea>
        </label>

        <div class="button-row">
          <button type="submit" ${state.status === "saving" ? "disabled" : ""}>
            ${state.editingId === null ? "Dodaj" : "Zapisz"}
          </button>
          ${state.editingId === null ? "" : '<button id="cancelEdit" type="button" class="secondary">Anuluj</button>'}
        </div>
      </form>
    </aside>
  `;
}

function renderCategoryTotals(): string {
  const totals = mergeCategoryTotals();

  return `
    <section class="panel" aria-label="Kategorie budżetu">
      <div class="panel-heading">
        <div>
          <p class="eyebrow">Limity miesięczne</p>
          <h2>Kategorie</h2>
        </div>
      </div>
      <div class="category-list">
        ${totals.map((total) => renderCategoryTotal(total)).join("")}
      </div>
    </section>
  `;
}

function renderCategoryTotal(total: CategoryTotal): string {
  const category = categoryByCode(total.category);
  const limit = total.monthlyLimit;
  const percent = limit === null || limit <= 0 ? 0 : Math.min(100, Math.round((total.expense / limit) * 100));
  const limitText = limit === null ? "bez limitu" : `${formatMoney(total.expense)} / ${formatMoney(limit)}`;

  return `
    <article class="category-row">
      <div>
        <strong>${escapeHtml(category.name)}</strong>
        <span>${limitText}</span>
      </div>
      <div class="progress-track" aria-hidden="true">
        <span style="width: ${percent}%"></span>
      </div>
    </article>
  `;
}

function renderTransactions(): string {
  return `
    <section class="panel transaction-panel" aria-label="Lista transakcji">
      <div class="panel-heading">
        <div>
          <p class="eyebrow">${state.summary.transactionCount} pozycji</p>
          <h2>Transakcje</h2>
        </div>
        <button id="refresh" type="button" class="secondary" ${state.status === "loading" ? "disabled" : ""}>Odśwież</button>
      </div>

      <div class="transaction-table" role="table" aria-label="Transakcje budżetu">
        <div class="transaction-row table-head" role="row">
          <span role="columnheader">Data</span>
          <span role="columnheader">Nazwa</span>
          <span role="columnheader">Kategoria</span>
          <span role="columnheader">Kwota</span>
          <span role="columnheader">Akcje</span>
        </div>
        ${state.entries.length === 0 ? renderEmptyRows() : state.entries.map((entry) => renderEntry(entry)).join("")}
      </div>
    </section>
  `;
}

function renderEmptyRows(): string {
  return `
    <div class="empty-state">
      Brak transakcji dla wybranego miesiąca.
    </div>
  `;
}

function renderEntry(entry: BudgetEntry): string {
  const amountClass = entry.type === "income" ? "amount-income" : "amount-expense";
  const amountPrefix = entry.type === "income" ? "+" : "-";

  return `
    <div class="transaction-row" role="row">
      <span role="cell" data-label="Data">${escapeHtml(entry.occurredAt)}</span>
      <span role="cell" data-label="Nazwa">
        <strong>${escapeHtml(entry.title)}</strong>
        ${entry.note === null ? "" : `<small>${escapeHtml(entry.note)}</small>`}
      </span>
      <span role="cell" data-label="Kategoria">${escapeHtml(categoryByCode(entry.category).name)}</span>
      <span role="cell" data-label="Kwota" class="${amountClass}">${amountPrefix}${formatMoney(entry.amount)}</span>
      <span role="cell" data-label="Akcje" class="row-actions">
        <button type="button" class="icon-button edit-entry" data-id="${entry.id}" aria-label="Edytuj ${escapeAttribute(entry.title)}">Edytuj</button>
        <button type="button" class="icon-button danger delete-entry" data-id="${entry.id}" aria-label="Usuń ${escapeAttribute(entry.title)}">Usuń</button>
      </span>
    </div>
  `;
}

function renderRuntimePanel(): string {
  return `
    <section class="panel runtime-panel" aria-label="Konfiguracja runtime">
      <div class="panel-heading">
        <div>
          <p class="eyebrow">Runtime</p>
          <h2>Połączenie API</h2>
        </div>
      </div>
      <div class="runtime-grid">
        <label class="field">
          <span>API base URL</span>
          <input id="apiBaseUrl" spellcheck="false" value="${escapeAttribute(state.draftApiBaseUrl)}" />
        </label>
        <button id="applyApiBaseUrl" type="button">Zastosuj</button>
      </div>
    </section>
  `;
}

function bindEvents(): void {
  document.querySelector<HTMLFormElement>("#transactionForm")?.addEventListener("submit", (event) => {
    event.preventDefault();
    readForm();
    void saveTransaction();
  });

  document.querySelector<HTMLButtonElement>("#refresh")?.addEventListener("click", () => {
    void loadBudget();
  });

  document.querySelector<HTMLInputElement>("#month")?.addEventListener("change", (event) => {
    state.month = (event.target as HTMLInputElement).value || currentMonth();
    void loadBudget();
  });

  document.querySelector<HTMLInputElement>("#apiBaseUrl")?.addEventListener("input", (event) => {
    state.draftApiBaseUrl = (event.target as HTMLInputElement).value;
  });

  document.querySelector<HTMLButtonElement>("#applyApiBaseUrl")?.addEventListener("click", () => {
    state.config = { ...state.config, apiBaseUrl: normalizeBaseUrl(state.draftApiBaseUrl) };
    state.draftApiBaseUrl = state.config.apiBaseUrl;
    window.localStorage.setItem(STORAGE_KEY, state.config.apiBaseUrl);
    void bootstrap();
  });

  document.querySelector<HTMLButtonElement>("#cancelEdit")?.addEventListener("click", () => {
    state.form = emptyForm();
    state.editingId = null;
    render();
  });

  document.querySelectorAll<HTMLButtonElement>(".edit-entry").forEach((button) => {
    button.addEventListener("click", () => startEditing(Number(button.dataset.id)));
  });

  document.querySelectorAll<HTMLButtonElement>(".delete-entry").forEach((button) => {
    button.addEventListener("click", () => {
      const id = Number(button.dataset.id);

      if (Number.isInteger(id)) {
        void deleteTransaction(id);
      }
    });
  });
}

function readForm(): void {
  const selectedType = document.querySelector<HTMLInputElement>('input[name="type"]:checked')?.value;

  state.form = {
    title: readInput("#title"),
    amount: readInput("#amount"),
    type: selectedType === "income" ? "income" : "expense",
    category: readInput("#category"),
    occurredAt: readInput("#occurredAt"),
    note: readInput("#note")
  };
}

function readInput(selector: string): string {
  const input = document.querySelector<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>(selector);

  return input?.value ?? "";
}

function startEditing(id: number): void {
  const entry = state.entries.find((item) => item.id === id);

  if (!entry) {
    return;
  }

  state.editingId = entry.id;
  state.form = {
    title: entry.title,
    amount: String(entry.amount),
    type: entry.type,
    category: entry.category,
    occurredAt: entry.occurredAt,
    note: entry.note ?? ""
  };
  render();
}

function mergeCategoryTotals(): CategoryTotal[] {
  const totalsByCategory = new Map(state.summary.categoryTotals.map((total) => [total.category, total]));

  return state.categories
    .filter((category) => category.code !== "salary")
    .map((category) => totalsByCategory.get(category.code) ?? {
      category: category.code,
      income: 0,
      expense: 0,
      balance: 0,
      monthlyLimit: category.monthlyLimit
    });
}

function categoryByCode(code: string): BudgetCategory {
  return state.categories.find((category) => category.code === code) ?? {
    code,
    name: code,
    monthlyLimit: null
  };
}

function statusLabel(status: RequestStatus): string {
  switch (status) {
    case "loading":
      return "Ładowanie";
    case "ready":
      return "Gotowe";
    case "saving":
      return "Zapis";
    case "error":
      return "Błąd";
    case "idle":
      return "Start";
  }
}

function formatMoney(value: number): string {
  return currency.format(value);
}

function escapeHtml(value: string): string {
  return value
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function escapeAttribute(value: string): string {
  return escapeHtml(value);
}
