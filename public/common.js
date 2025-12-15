const apiBase = "/api";
const routes = {
  users: "/users.php",
  skills: "/skills.php",
  exchanges: "/exchanges.php",
  me: "/me.php",
};

const tokenKey = "skillshare_token";

function getToken() {
  return localStorage.getItem(tokenKey);
}

function setToken(token) {
  if (token) {
    localStorage.setItem(tokenKey, token);
    document.cookie = `${tokenKey}=${token}; path=/`;
  }
}

function clearToken() {
  localStorage.removeItem(tokenKey);
  document.cookie = `${tokenKey}=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT`;
}

function decodeTokenPayload() {
  let token = getToken();
  if (!token) {
    const match = document.cookie.match(
      new RegExp(`(?:^|; )${tokenKey}=([^;]+)`),
    );
    if (match) {
      token = decodeURIComponent(match[1]);
      localStorage.setItem(tokenKey, token);
    }
  }
  if (!token) return null;
  const parts = token.split(".");
  if (parts.length !== 3) return null;
  try {
    const base64 = parts[1].replace(/-/g, "+").replace(/_/g, "/");
    const json = atob(base64);
    return JSON.parse(json);
  } catch (_) {
    return null;
  }
}

async function apiRequest(path, options = {}) {
  const headers = { ...(options.headers || {}) };
  if (!headers["Content-Type"] && options.body !== undefined) {
    headers["Content-Type"] = "application/json";
  }
  const token = getToken();
  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const response = await fetch(`${apiBase}${path}`, {
    ...options,
    headers,
  });

  let payload = null;
  if (response.status !== 204) {
    try {
      payload = await response.json();
    } catch (_) {
      /* ignore */
    }
  }

  if (!response.ok) {
    const msg = payload?.error || `Ошибка ${response.status}`;
    throw new Error(msg);
  }

  return payload;
}

function setStatus(text, type = "info") {
  const statusBox = document.getElementById("status");
  if (!statusBox) return;
  const hasText = Boolean(text);
  statusBox.textContent = hasText ? text : "";
  statusBox.classList.remove("ok", "err");
  if (!hasText) {
    statusBox.style.display = "none";
    statusBox.style.padding = "0";
    statusBox.style.margin = "0";
    statusBox.style.borderWidth = "0";
    return;
  }
  statusBox.style.display = "block";
  statusBox.style.padding = "12px 14px";
  statusBox.style.margin = "10px 0 18px";
  statusBox.style.borderWidth = "1px";
  statusBox.textContent = text;
  if (type === "ok") statusBox.classList.add("ok");
  if (type === "err") statusBox.classList.add("err");
}

function populateSelect(select, items, labelKey = "name") {
  select.innerHTML = "";
  if (!items.length) {
    const opt = document.createElement("option");
    opt.textContent = "Нет данных";
    opt.value = "";
    select.appendChild(opt);
    select.disabled = true;
    return;
  }
  select.disabled = false;
  items.forEach((item) => {
    const opt = document.createElement("option");
    opt.value = item.id;
    opt.textContent = item[labelKey];
    select.appendChild(opt);
  });
}

function formatDate(value) {
  try {
    return new Date(value).toLocaleString();
  } catch (_) {
    return value || "";
  }
}

async function refreshAdminNav() {
  const adminLinks = document.querySelectorAll("[data-admin-link]");
  if (!adminLinks.length) return;
  let isAdmin = false;
  const payload = decodeTokenPayload();
  if (payload?.role === "admin") {
    isAdmin = true;
  }
  try {
    if (!isAdmin) {
      const res = await apiRequest(routes.me);
      isAdmin = res?.user?.role === "admin";
    }
  } catch (_) {
    /* ignore */
  }
  adminLinks.forEach((link) => {
    link.style.display = isAdmin ? "inline-block" : "none";
  });
}

window.refreshAdminNav = refreshAdminNav;
